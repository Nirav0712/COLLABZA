<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\ProfileModel;
use App\Models\SocialLinkModel;
use App\Services\LinkValidatorService;

/**
 * Owner-scoped Social Media, Google Drive, Personal Website & WhatsApp URL management.
 */
final class SocialLinkController
{
    public function index(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/links' : '/creator/links';
        $pdo = Bootstrap::db();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $links = (new SocialLinkModel($pdo))->listByOwner($userId);
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('shared/social_links', [
            'pageTitle' => 'Social & External Links — COLLABZA',
            'currentPath' => $baseRoute,
            'baseRoute' => $baseRoute,
            'user' => $user,
            'profile' => $profile,
            'links' => $links,
            'platforms' => LinkValidatorService::PLATFORMS,
            'customIcons' => LinkValidatorService::CUSTOM_ICONS,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function store(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/links' : '/creator/links';
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput($input);

        $platform = LinkValidatorService::normalizePlatformKey((string) ($input['platform'] ?? ''), true) ?? '';
        $title = trim((string) ($input['title'] ?? ''));
        $rawUrl = trim((string) ($input['url'] ?? ''));
        $sortRaw = $input['sort_order'] ?? null;
        $sortOrder = ($sortRaw !== null && $sortRaw !== '') ? max(0, (int) $sortRaw) : null;
        $isActive = ($input['is_active'] ?? '1') === '1';
        $customIcon = LinkValidatorService::normalizeCustomIcon(isset($input['custom_icon']) ? (string) $input['custom_icon'] : null);

        $validator = new Validator();
        $validator->validate(array_merge($input, ['platform' => $platform]), [
            'platform' => 'required|in:' . implode(',', array_keys(LinkValidatorService::PLATFORMS)),
            'title' => 'max:120',
            'url' => 'required|max:500',
        ]);

        $urlCheck = LinkValidatorService::validateSocialUrl($platform, $rawUrl);
        if (!$urlCheck['ok']) {
            $validator->addError('url', (string) ($urlCheck['error'] ?? 'Invalid URL.'));
        }

        if ($validator->errors() !== []) {
            Session::set('_form_errors', $validator->errors());
            Session::flash('error', 'Please review the highlighted link fields.');
            Response::redirect($baseRoute);
        }

        (new SocialLinkModel($pdo))->create(
            $userId,
            (string) ($urlCheck['platform'] ?? $platform),
            $title !== '' ? $title : null,
            (string) $urlCheck['url'],
            $sortOrder,
            $isActive,
            $customIcon
        );
        Session::clearOldInput();
        Logger::info('Social link added', ['user_id' => $userId, 'platform' => $platform], 'profile');
        Session::flash('success', 'External link added successfully.');
        Response::redirect($baseRoute);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/links' : '/creator/links';
        $linkId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $model = new SocialLinkModel($pdo);

        if ($model->findOwned($linkId, $userId) === null) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to edit this link.'), 403);
            return;
        }

        $input = $request->all();
        $platform = LinkValidatorService::normalizePlatformKey((string) ($input['platform'] ?? ''), true) ?? '';
        $title = trim((string) ($input['title'] ?? ''));
        $rawUrl = trim((string) ($input['url'] ?? ''));
        $sortRaw = $input['sort_order'] ?? null;
        $sortOrder = ($sortRaw !== null && $sortRaw !== '') ? max(0, (int) $sortRaw) : null;
        $customIcon = LinkValidatorService::normalizeCustomIcon(isset($input['custom_icon']) ? (string) $input['custom_icon'] : null);

        $urlCheck = LinkValidatorService::validateSocialUrl($platform, $rawUrl);
        if (!$urlCheck['ok']) {
            Session::flash('error', (string) ($urlCheck['error'] ?? 'Invalid URL.'));
            Response::redirect($baseRoute);
        }

        $model->updateOwned(
            $linkId,
            $userId,
            (string) ($urlCheck['platform'] ?? $platform),
            $title !== '' ? $title : null,
            (string) $urlCheck['url'],
            ($input['is_active'] ?? '1') === '1',
            $sortOrder,
            $customIcon
        );

        Logger::info('Social link updated', ['user_id' => $userId, 'link_id' => $linkId], 'profile');
        Session::flash('success', 'Link updated.');
        Response::redirect($baseRoute);
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/links' : '/creator/links';
        $linkId = (int) ($params['id'] ?? 0);
        $model = new SocialLinkModel(Bootstrap::db());

        if ($model->findOwned($linkId, $userId) === null) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to delete this link.'), 403);
            return;
        }

        $model->deleteOwned($linkId, $userId);
        Logger::info('Social link deleted', ['user_id' => $userId, 'link_id' => $linkId], 'profile');
        Session::flash('success', 'Link removed.');
        Response::redirect($baseRoute);
    }
}
