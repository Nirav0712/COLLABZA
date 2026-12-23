<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\PortfolioModel;
use App\Models\ProfileModel;
use App\Models\SocialLinkModel;
use App\Models\TaxonomyModel;
use App\Services\CustomServiceRequestService;
use App\Services\PrivacyFilterService;

/**
 * Owner-scoped profile onboarding and Phase 04 profile management for Brands and Creators.
 */
final class ProfileController
{
    public function editBrand(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();
        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $portfolioCount = (new PortfolioModel($pdo))->countPublishedByOwner($userId);
        $socialCount = (new SocialLinkModel($pdo))->countActiveByOwner($userId);
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('brand/profile', [
            'pageTitle' => 'Brand Profile & Onboarding — COLLABZA',
            'currentPath' => '/brand/profile',
            'user' => $user,
            'profile' => $profile,
            'completion' => ProfileModel::calculateCompletion($profile, 'brand', $portfolioCount, $socialCount),
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
            'cities' => (new LocationModel($pdo))->activeCities(),
            'localities' => (new LocationModel($pdo))->activeLocalities(),
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function updateBrand(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $profileModel = new ProfileModel($pdo);
        $existing = $profileModel->findByUserId($userId);

        if ($existing === null) {
            Response::html(View::renderSafeError(404, 'Profile Not Found', 'Your brand profile could not be located.'), 404);
            return;
        }

        $input = $request->all();
        Session::flashInput($input);

        $validator = new Validator();
        $validator->validate($input, [
            'display_name' => 'required|min:2|max:150',
            'tagline' => 'max:191',
            'category_id' => 'required|integer',
            'city_id' => 'required|integer',
            'locality_id' => 'integer',
            'bio' => 'max:1500',
            'website_url' => 'url|max:255',
        ]);

        foreach (['tagline', 'bio'] as $textField) {
            $check = PrivacyFilterService::inspect((string) ($input[$textField] ?? ''));
            if (!$check['clean']) {
                $validator->addError($textField, (string) $check['reason']);
            }
        }

        $taxonomy = new TaxonomyModel($pdo);
        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId > 0 && !$taxonomy->categoryExists($categoryId)) {
            $validator->addError('category_id', 'Selected business category is invalid.');
        }

        $locationModel = new LocationModel($pdo);
        $cityId = (int) ($input['city_id'] ?? 0);
        $localityRaw = trim((string) ($input['locality_id'] ?? ''));
        $localityId = $localityRaw !== '' ? (int) $localityRaw : null;
        $resolvedLoc = $cityId > 0 ? $locationModel->resolveCityAndLocality($cityId, $localityId) : null;
        if ($cityId > 0 && $resolvedLoc === null) {
            $validator->addError('locality_id', 'Selected city or locality is invalid.');
        }

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $uploadsDir = (string) $appCfg['paths']['uploads'];
        $maxBytes = (int) $secCfg['uploads']['max_image_bytes'];
        $allowedMimes = (array) $secCfg['uploads']['allowed_image_mimes'];

        $avatarPath = null;
        if (isset($_FILES['avatar']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = Uploader::storeImage($_FILES['avatar'], $uploadsDir, 'logos', $maxBytes, $allowedMimes);
            if (!$uploadRes['ok']) {
                $validator->addError('avatar', (string) ($uploadRes['error'] ?? 'Invalid brand logo image.'));
            } else {
                $avatarPath = $uploadRes['path'];
            }
        }

        $coverPath = null;
        if (isset($_FILES['cover']) && (int) ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $coverRes = Uploader::storeImage($_FILES['cover'], $uploadsDir, 'covers', $maxBytes, $allowedMimes);
            if (!$coverRes['ok']) {
                $validator->addError('cover', (string) ($coverRes['error'] ?? 'Invalid cover image.'));
            } else {
                $coverPath = $coverRes['path'];
            }
        }

        $errors = $validator->errors();
        if ($errors !== []) {
            if ($avatarPath !== null) {
                Uploader::deletePublicImage($avatarPath, $uploadsDir);
            }
            if ($coverPath !== null) {
                Uploader::deletePublicImage($coverPath, $uploadsDir);
            }
            Session::set('_form_errors', $errors);
            Session::flash('error', 'Please fix the errors below before saving.');
            Response::redirect('/brand/profile');
        }

        $profileModel->updateBrandProfile($userId, $existing, [
            'display_name' => $input['display_name'],
            'tagline' => $input['tagline'] ?? null,
            'category_id' => $categoryId,
            'country_id' => $resolvedLoc['country_id'] ?? null,
            'state_id' => $resolvedLoc['state_id'] ?? null,
            'city_id' => $resolvedLoc['city_id'],
            'locality_id' => $resolvedLoc['locality_id'] ?? null,
            'bio' => $input['bio'] ?? null,
            'website_url' => $input['website_url'] ?? null,
            'avatar_path' => $avatarPath,
            'cover_path' => $coverPath,
        ]);

        if ($avatarPath !== null && !empty($existing['avatar_path'])) {
            Uploader::deletePublicImage((string) $existing['avatar_path'], $uploadsDir);
        }
        if ($coverPath !== null && !empty($existing['cover_path'])) {
            Uploader::deletePublicImage((string) $existing['cover_path'], $uploadsDir);
        }

        Session::clearOldInput();
        Logger::info('Brand profile updated', ['user_id' => $userId], 'profile');
        Session::flash('success', 'Brand profile updated successfully.');
        Response::redirect('/brand/profile');
    }

    public function editCreator(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();
        $profileModel = new ProfileModel($pdo);
        $profile = $profileModel->findByUserId($userId) ?? [];
        $taxonomy = new TaxonomyModel($pdo);
        $portfolioCount = (new PortfolioModel($pdo))->countPublishedByOwner($userId);
        $socialCount = (new SocialLinkModel($pdo))->countActiveByOwner($userId);
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('creator/profile', [
            'pageTitle' => 'Creator Profile & Onboarding — COLLABZA',
            'currentPath' => '/creator/profile',
            'user' => $user,
            'profile' => $profile,
            'additionalCategoryIds' => $profileModel->getAdditionalCategoryIds($userId),
            'selectedCategoryIds' => $profileModel->getSelectedCategoryIds($userId, $profile),
            'selectedSubcategoryIds' => $profileModel->getSelectedSubcategoryIds($userId, $profile),
            'categoryTree' => $taxonomy->activeTree(),
            'myCustomRequests' => (new CustomServiceRequestService($pdo))->listForUser($userId),
            'completion' => ProfileModel::calculateCompletion($profile, 'creator', $portfolioCount, $socialCount),
            'categories' => $taxonomy->activeCategories(),
            'subcategories' => $taxonomy->activeSubcategories(),
            'cities' => (new LocationModel($pdo))->activeCities(),
            'localities' => (new LocationModel($pdo))->activeLocalities(),
            'creatorTypes' => [
                'influencer' => 'Influencer / Content Creator',
                'designer' => 'Graphic Designer',
                'photographer' => 'Photographer',
                'videographer' => 'Videographer / Editor',
                'production_team' => 'Production Team',
                'agency' => 'Creative Agency',
                'other' => 'Other Creative Professional',
            ],
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function updateCreator(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $profileModel = new ProfileModel($pdo);
        $existing = $profileModel->findByUserId($userId);

        if ($existing === null) {
            Response::html(View::renderSafeError(404, 'Profile Not Found', 'Your creator profile could not be located.'), 404);
            return;
        }

        $input = $request->all();
        Session::flashInput($input);

        $validator = new Validator();
        $validator->validate($input, [
            'display_name' => 'required|min:2|max:150',
            'tagline' => 'max:191',
            'account_type' => 'required|in:influencer,designer,photographer,videographer,production_team,agency,other',
            'category_id' => 'integer',
            'subcategory_id' => 'integer',
            'city_id' => 'required|integer',
            'locality_id' => 'integer',
            'languages' => 'max:255',
            'experience' => 'max:100',
            'skills' => 'max:1000',
            'services_offered' => 'max:1200',
            'starting_price' => 'numeric',
            'website_url' => 'url|max:255',
            'bio' => 'max:2000',
        ]);

        foreach (['tagline', 'bio', 'skills', 'services_offered', 'languages', 'experience'] as $textField) {
            $check = PrivacyFilterService::inspect((string) ($input[$textField] ?? ''));
            if (!$check['clean']) {
                $validator->addError($textField, (string) $check['reason']);
            }
        }

        if (isset($input['starting_price']) && trim((string) $input['starting_price']) !== '' && (float) $input['starting_price'] < 0) {
            $validator->addError('starting_price', 'Starting price cannot be negative.');
        }

        $taxonomy = new TaxonomyModel($pdo);
        $categoryId = (int) ($input['category_id'] ?? 0);
        $subcategoryId = trim((string) ($input['subcategory_id'] ?? '')) !== '' ? (int) $input['subcategory_id'] : null;
        $additionalCategories = [];
        $subToCatMap = [];

        if (isset($input['service_category_ids']) && is_array($input['service_category_ids'])) {
            $rawCats = $input['service_category_ids'];
            if ($categoryId > 0 && !in_array($categoryId, array_map('intval', $rawCats), true)) {
                array_unshift($rawCats, $categoryId);
            }
            $rawSubs = isset($input['service_subcategory_ids']) && is_array($input['service_subcategory_ids'])
                ? $input['service_subcategory_ids']
                : [];
            $sel = $taxonomy->validateMultiSelection($rawCats, $rawSubs);
            if ($sel['category_ids'] === []) {
                $validator->addError('category_id', 'Please select at least one professional category.');
            }
            if ($sel['invalid_subcategories'] !== []) {
                $validator->addError('subcategory_id', 'One or more selected subcategories do not match a selected parent category.');
            }
            $categoryId = ($categoryId > 0 && in_array($categoryId, $sel['category_ids'], true))
                ? $categoryId
                : (int) ($sel['category_ids'][0] ?? 0);
            $additionalCategories = array_values(array_filter(
                $sel['category_ids'],
                static fn (int $cid): bool => $cid !== $categoryId
            ));
            $subToCatMap = $sel['sub_to_cat'];
            if ($subcategoryId === null || ($subToCatMap[$subcategoryId] ?? 0) !== $categoryId) {
                $subcategoryId = null;
                foreach ($subToCatMap as $sid => $pCid) {
                    if ((int) $pCid === $categoryId) {
                        $subcategoryId = (int) $sid;
                        break;
                    }
                }
            }
        } else {
            if ($categoryId <= 0 || !$taxonomy->categoryExists($categoryId)) {
                $validator->addError('category_id', 'Selected primary category is invalid.');
            }
            if (isset($input['additional_categories']) && is_array($input['additional_categories'])) {
                foreach ($input['additional_categories'] as $addId) {
                    $cid = (int) $addId;
                    if ($cid > 0 && $taxonomy->categoryExists($cid) && !in_array($cid, $additionalCategories, true)) {
                        $additionalCategories[] = $cid;
                    }
                }
            }
            if ($subcategoryId !== null && $categoryId > 0 && !$taxonomy->subcategoryBelongsTo($subcategoryId, $categoryId)) {
                $validator->addError('subcategory_id', 'Selected subcategory does not belong to the chosen primary category.');
            } elseif ($subcategoryId !== null && $categoryId > 0) {
                $subToCatMap[$subcategoryId] = $categoryId;
            }
        }

        $locationModel = new LocationModel($pdo);
        $cityId = (int) ($input['city_id'] ?? 0);
        $localityRaw = trim((string) ($input['locality_id'] ?? ''));
        $localityId = $localityRaw !== '' ? (int) $localityRaw : null;
        $resolvedLoc = $cityId > 0 ? $locationModel->resolveCityAndLocality($cityId, $localityId) : null;
        if ($cityId > 0 && $resolvedLoc === null) {
            $validator->addError('locality_id', 'Selected city or locality is invalid.');
        }

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $uploadsDir = (string) $appCfg['paths']['uploads'];
        $maxBytes = (int) $secCfg['uploads']['max_image_bytes'];
        $allowedMimes = (array) $secCfg['uploads']['allowed_image_mimes'];

        $avatarPath = null;
        if (isset($_FILES['avatar']) && (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = Uploader::storeImage($_FILES['avatar'], $uploadsDir, 'avatars', $maxBytes, $allowedMimes);
            if (!$uploadRes['ok']) {
                $validator->addError('avatar', (string) ($uploadRes['error'] ?? 'Invalid profile image.'));
            } else {
                $avatarPath = $uploadRes['path'];
            }
        }

        $coverPath = null;
        if (isset($_FILES['cover']) && (int) ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $coverRes = Uploader::storeImage($_FILES['cover'], $uploadsDir, 'covers', $maxBytes, $allowedMimes);
            if (!$coverRes['ok']) {
                $validator->addError('cover', (string) ($coverRes['error'] ?? 'Invalid cover image.'));
            } else {
                $coverPath = $coverRes['path'];
            }
        }

        $errors = $validator->errors();
        if ($errors !== []) {
            if ($avatarPath !== null) {
                Uploader::deletePublicImage($avatarPath, $uploadsDir);
            }
            if ($coverPath !== null) {
                Uploader::deletePublicImage($coverPath, $uploadsDir);
            }
            Session::set('_form_errors', $errors);
            Session::flash('error', 'Please review the highlighted fields before saving.');
            Response::redirect('/creator/profile');
        }

        $profileModel->updateCreatorProfile($userId, $existing, [
            'display_name' => $input['display_name'],
            'tagline' => $input['tagline'] ?? null,
            'account_type' => $input['account_type'],
            'category_id' => $categoryId,
            'subcategory_id' => $subcategoryId,
            'additional_categories' => $additionalCategories,
            'subcategory_map' => $subToCatMap,
            'country_id' => $resolvedLoc['country_id'] ?? null,
            'state_id' => $resolvedLoc['state_id'] ?? null,
            'city_id' => $resolvedLoc['city_id'],
            'locality_id' => $resolvedLoc['locality_id'] ?? null,
            'languages' => $input['languages'] ?? null,
            'experience' => $input['experience'] ?? null,
            'skills' => $input['skills'] ?? null,
            'services_offered' => $input['services_offered'] ?? null,
            'starting_price' => $input['starting_price'] ?? null,
            'website_url' => $input['website_url'] ?? null,
            'bio' => $input['bio'] ?? null,
            'avatar_path' => $avatarPath,
            'cover_path' => $coverPath,
        ]);

        if ($avatarPath !== null && !empty($existing['avatar_path'])) {
            Uploader::deletePublicImage((string) $existing['avatar_path'], $uploadsDir);
        }
        if ($coverPath !== null && !empty($existing['cover_path'])) {
            Uploader::deletePublicImage((string) $existing['cover_path'], $uploadsDir);
        }

        Session::clearOldInput();
        Logger::info('Creator profile updated', ['user_id' => $userId], 'profile');
        Session::flash('success', 'Creator profile updated successfully.');
        Response::redirect('/creator/profile');
    }
}
