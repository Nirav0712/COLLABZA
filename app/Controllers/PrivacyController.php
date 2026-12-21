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
use App\Models\PrivacySettingsModel;
use App\Models\ProfileModel;

/**
 * Owner-scoped Instagram-style & granular section privacy controls.
 */
final class PrivacyController
{
    public function edit(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/privacy' : '/creator/privacy';
        $pdo = Bootstrap::db();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $privacy = (new PrivacySettingsModel($pdo))->getOrDefault($userId, (string) ($profile['privacy_level'] ?? 'public'));
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('shared/privacy_settings', [
            'pageTitle' => 'Privacy Controls — COLLABZA',
            'currentPath' => $baseRoute,
            'baseRoute' => $baseRoute,
            'user' => $user,
            'profile' => $profile,
            'privacy' => $privacy,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Response::html($html);
    }

    public function update(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $baseRoute = (string) $user['role'] === 'brand' ? '/brand/privacy' : '/creator/privacy';
        $input = $request->all();

        $validator = new Validator();
        $validator->validate($input, [
            'profile_visibility' => 'required|in:public,followers,private',
            'about_visibility' => 'required|in:public,followers,private',
            'portfolio_visibility' => 'required|in:public,followers,private',
            'social_links_visibility' => 'required|in:public,followers,private',
            'contact_visibility' => 'required|in:public,followers,private',
        ]);

        if ($validator->errors() !== []) {
            Session::set('_form_errors', $validator->errors());
            Session::flash('error', 'Please select valid privacy options.');
            Response::redirect($baseRoute);
        }

        (new PrivacySettingsModel(Bootstrap::db()))->saveForUser($userId, [
            'profile_visibility' => (string) $input['profile_visibility'],
            'about_visibility' => (string) $input['about_visibility'],
            'portfolio_visibility' => (string) $input['portfolio_visibility'],
            'social_links_visibility' => (string) $input['social_links_visibility'],
            'contact_visibility' => (string) $input['contact_visibility'],
        ]);

        Logger::info('Privacy settings updated', [
            'user_id' => $userId,
            'profile_visibility' => (string) $input['profile_visibility'],
        ], 'security');
        Session::flash('success', 'Privacy settings updated. Public mobile numbers remain protected until conversation unlock.');
        Response::redirect($baseRoute);
    }
}
