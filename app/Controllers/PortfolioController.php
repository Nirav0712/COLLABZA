<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Sanitizer;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\View;
use App\Models\PortfolioModel;
use App\Models\ProfileModel;
use App\Models\TaxonomyModel;
use App\Services\LinkValidatorService;
use App\Services\PortfolioConfigService;
use App\Services\PrivacyFilterService;

/**
 * Owner-scoped portfolio gallery management for Creators and Brands.
 */
final class PortfolioController
{
    public function index(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $role = (string) $user['role'];
        $baseRoute = $role === 'brand' ? '/brand/portfolio' : '/creator/portfolio';
        $pdo = Bootstrap::db();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $items = (new PortfolioModel($pdo))->listByOwner($userId);
        $taxonomy = new TaxonomyModel($pdo);
        $categories = $taxonomy->activeCategories();
        $subcategories = $taxonomy->activeSubcategories();
        $categoryConfigs = (new PortfolioConfigService($pdo))->activeConfigsMap();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('shared/portfolio_manager', [
            'pageTitle' => 'Portfolio Manager — COLLABZA',
            'currentPath' => $baseRoute,
            'baseRoute' => $baseRoute,
            'user' => $user,
            'profile' => $profile,
            'items' => $items,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'categoryConfigs' => $categoryConfigs,
            'workCategories' => PortfolioModel::WORK_CATEGORIES,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function store(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/portfolio' : '/creator/portfolio';
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput($input);

        $validator = new Validator();
        $validator->validate($input, [
            'title' => 'required|min:2|max:180',
            'description' => 'max:1500',
            'category_id' => 'integer',
            'work_category' => 'required|in:' . implode(',', array_keys(PortfolioModel::WORK_CATEGORIES)),
            'media_type' => 'required|in:image,video,link',
            'project_url' => 'url|max:500',
        ]);

        foreach (['title', 'description'] as $tf) {
            $chk = PrivacyFilterService::inspect((string) ($input[$tf] ?? ''));
            if (!$chk['clean']) {
                $validator->addError($tf, (string) $chk['reason']);
            }
        }

        $categoryId = !empty($input['category_id']) ? (int) $input['category_id'] : null;
        if ($categoryId !== null && !(new TaxonomyModel($pdo))->categoryExists($categoryId)) {
            $validator->addError('category_id', 'Selected category is invalid.');
        }

        $subcategoryId = !empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null;
        if ($subcategoryId !== null) {
            if ($categoryId === null || !(new TaxonomyModel($pdo))->subcategoryBelongsTo($subcategoryId, $categoryId)) {
                $validator->addError('subcategory_id', 'Selected subcategory does not belong to the chosen category.');
            }
        }

        $metaRes = (new PortfolioConfigService($pdo))->sanitizeItemMetadata(
            $categoryId,
            isset($input['meta']) && is_array($input['meta']) ? $input['meta'] : []
        );
        if (!$metaRes['ok']) {
            foreach ($metaRes['errors'] as $mk => $mErr) {
                $validator->addError($mk, $mErr);
            }
        }

        $mediaType = (string) ($input['media_type'] ?? 'image');
        $videoUrl = null;
        $rawVideo = trim((string) ($input['video_url'] ?? ''));
        if ($mediaType === 'video' || $rawVideo !== '') {
            $vCheck = LinkValidatorService::validateVideoUrl($rawVideo);
            if (!$vCheck['ok']) {
                $validator->addError('video_url', (string) $vCheck['error']);
            } else {
                $videoUrl = $vCheck['url'];
            }
        }

        $projectUrl = null;
        $rawProj = trim((string) ($input['project_url'] ?? ''));
        if ($rawProj !== '') {
            $projectUrl = Sanitizer::safeUrl($rawProj);
            if ($projectUrl === null) {
                $validator->addError('project_url', 'Project URL must be a valid HTTP or HTTPS link.');
            }
        } elseif ($mediaType === 'link') {
            $validator->addError('project_url', 'Project URL is required for external link items.');
        }

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $uploadsDir = (string) $appCfg['paths']['uploads'];
        $imagePath = null;
        $hasFile = isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasFile) {
            $uploadRes = Uploader::storeImage(
                $_FILES['image'],
                $uploadsDir,
                'portfolios',
                (int) $secCfg['uploads']['max_image_bytes'],
                (array) $secCfg['uploads']['allowed_image_mimes']
            );
            if (!$uploadRes['ok']) {
                $validator->addError('image', (string) ($uploadRes['error'] ?? 'Invalid portfolio image.'));
            } else {
                $imagePath = $uploadRes['path'];
            }
        } elseif ($mediaType === 'image') {
            $validator->addError('image', 'Please upload a portfolio image (JPG, PNG, or WEBP).');
        }

        $errors = $validator->errors();
        if ($errors !== []) {
            if ($imagePath !== null) {
                Uploader::deletePublicImage($imagePath, $uploadsDir);
            }
            Session::set('_form_errors', $errors);
            Session::flash('error', 'Please fix the portfolio form errors before saving.');
            Response::redirect($baseRoute);
        }

        (new PortfolioModel($pdo))->create($userId, [
            'title' => $input['title'],
            'description' => $input['description'] ?? null,
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'work_category' => $input['work_category'],
            'media_type' => $mediaType,
            'image_path' => $imagePath,
            'video_url' => $videoUrl,
            'project_url' => $projectUrl,
            'metadata' => $metaRes['metadata'] ?? [],
            'is_featured' => ($input['is_featured'] ?? '') === '1',
            'is_published' => ($input['is_published'] ?? '1') === '1' ? 1 : 0,
        ]);

        Session::clearOldInput();
        Logger::info('Portfolio item created', ['user_id' => $userId], 'profile');
        Session::flash('success', 'Portfolio item added successfully.');
        Response::redirect($baseRoute);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/portfolio' : '/creator/portfolio';
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $model = new PortfolioModel($pdo);
        $existing = $model->findOwned($itemId, $userId);

        if ($existing === null) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to edit this portfolio item.'), 403);
            return;
        }

        $input = $request->all();
        $validator = new Validator();
        $validator->validate($input, [
            'title' => 'required|min:2|max:180',
            'description' => 'max:1500',
            'category_id' => 'integer',
            'work_category' => 'required|in:' . implode(',', array_keys(PortfolioModel::WORK_CATEGORIES)),
            'media_type' => 'required|in:image,video,link',
            'project_url' => 'url|max:500',
        ]);

        foreach (['title', 'description'] as $tf) {
            $chk = PrivacyFilterService::inspect((string) ($input[$tf] ?? ''));
            if (!$chk['clean']) {
                $validator->addError($tf, (string) $chk['reason']);
            }
        }

        $mediaType = (string) ($input['media_type'] ?? 'image');
        $videoUrl = null;
        $rawVideo = trim((string) ($input['video_url'] ?? ''));
        if ($mediaType === 'video' || $rawVideo !== '') {
            $vCheck = LinkValidatorService::validateVideoUrl($rawVideo);
            if (!$vCheck['ok']) {
                $validator->addError('video_url', (string) $vCheck['error']);
            } else {
                $videoUrl = $vCheck['url'];
            }
        }

        $projectUrl = null;
        $rawProj = trim((string) ($input['project_url'] ?? ''));
        if ($rawProj !== '') {
            $projectUrl = Sanitizer::safeUrl($rawProj);
            if ($projectUrl === null) {
                $validator->addError('project_url', 'Invalid project URL.');
            }
        }

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $uploadsDir = (string) $appCfg['paths']['uploads'];
        $newImagePath = null;
        if (isset($_FILES['image']) && (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = Uploader::storeImage(
                $_FILES['image'],
                $uploadsDir,
                'portfolios',
                (int) $secCfg['uploads']['max_image_bytes'],
                (array) $secCfg['uploads']['allowed_image_mimes']
            );
            if (!$uploadRes['ok']) {
                $validator->addError('image', (string) ($uploadRes['error'] ?? 'Invalid image.'));
            } else {
                $newImagePath = $uploadRes['path'];
            }
        }

        $catId = !empty($input['category_id']) ? (int) $input['category_id'] : null;
        $subId = !empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null;
        if ($subId !== null && ($catId === null || !(new TaxonomyModel($pdo))->subcategoryBelongsTo($subId, $catId))) {
            $validator->addError('subcategory_id', 'Selected subcategory does not belong to the chosen category.');
        }
        $metaRes = (new PortfolioConfigService($pdo))->sanitizeItemMetadata(
            $catId,
            isset($input['meta']) && is_array($input['meta']) ? $input['meta'] : []
        );
        if (!$metaRes['ok']) {
            foreach ($metaRes['errors'] as $mk => $mErr) {
                $validator->addError($mk, $mErr);
            }
        }

        if ($validator->errors() !== []) {
            if ($newImagePath !== null) {
                Uploader::deletePublicImage($newImagePath, $uploadsDir);
            }
            Session::flash('error', implode(' ', $validator->errors()));
            Response::redirect($baseRoute);
        }

        $model->updateOwned($itemId, $userId, $existing, [
            'title' => $input['title'],
            'description' => $input['description'] ?? null,
            'category_id' => $catId,
            'subcategory_id' => $subId,
            'work_category' => $input['work_category'],
            'media_type' => $mediaType,
            'image_path' => $newImagePath,
            'video_url' => $videoUrl,
            'project_url' => $projectUrl,
            'metadata' => $metaRes['metadata'] ?? [],
            'is_featured' => ($input['is_featured'] ?? '') === '1',
            'is_published' => ($input['is_published'] ?? '') === '1',
        ]);

        if ($newImagePath !== null && !empty($existing['image_path'])) {
            Uploader::deletePublicImage((string) $existing['image_path'], $uploadsDir);
        }

        Logger::info('Portfolio item updated', ['user_id' => $userId, 'item_id' => $itemId], 'profile');
        Session::flash('success', 'Portfolio item updated.');
        Response::redirect($baseRoute);
    }

    /**
     * @param array<string, string> $params
     */
    public function delete(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/portfolio' : '/creator/portfolio';
        $itemId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $model = new PortfolioModel($pdo);
        $existing = $model->findOwned($itemId, $userId);

        if ($existing === null) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to delete this portfolio item.'), 403);
            return;
        }

        $model->deleteOwned($itemId, $userId);
        if (!empty($existing['image_path'])) {
            $appCfg = Bootstrap::config('app');
            Uploader::deletePublicImage((string) $existing['image_path'], (string) $appCfg['paths']['uploads']);
        }

        Logger::info('Portfolio item deleted', ['user_id' => $userId, 'item_id' => $itemId], 'profile');
        Session::flash('success', 'Portfolio item deleted.');
        Response::redirect($baseRoute);
    }

    /**
     * @param array<string, string> $params
     */
    public function move(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/portfolio' : '/creator/portfolio';
        $itemId = (int) ($params['id'] ?? 0);
        $dir = (string) $request->input('direction', 'up') === 'down' ? 'down' : 'up';

        $model = new PortfolioModel(Bootstrap::db());
        if ($model->findOwned($itemId, $userId) === null) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'Unauthorized portfolio reorder attempt.'), 403);
            return;
        }

        $model->moveOrder($itemId, $userId, $dir);
        Response::redirect($baseRoute);
    }
}
