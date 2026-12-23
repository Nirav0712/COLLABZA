<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CmsService;
use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Sanitizer;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\ProfileModel;
use App\Models\TaxonomyModel;
use App\Models\UserModel;
use PDOException;

/**
 * Handles Brand & Creator registration, login, and CSRF-protected logout.
 */
final class AuthController
{
    public function registerChoice(Request $request): void
    {
        $role = strtolower(trim((string) $request->query('role', '')));
        if ($role === 'brand') {
            Response::redirect('/register/brand');
        }
        if ($role === 'creator') {
            Response::redirect('/register/creator');
        }

        $html = View::render('auth/register_choice', [
            'pageTitle' => 'Join COLLABZA — Choose Account Type',
            'currentPath' => '/register',
        ]);
        Response::html($html);
    }

    public function showBrandRegister(Request $request): void
    {
        $pdo = Bootstrap::db();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $locBundle = (new LocationModel($pdo))->hierarchyBundle();
        $html = View::render('auth/register_brand', [
            'pageTitle' => 'Brand Registration (Free) — COLLABZA',
            'currentPath' => '/register/brand',
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
            'countries' => $locBundle['countries'],
            'states' => $locBundle['states'],
            'cities' => $locBundle['cities'],
            'localities' => $locBundle['localities'],
            'defaultCountryId' => $locBundle['default_country_id'],
            'errors' => is_array($errors) ? $errors : [],
        ]);
        Session::clearOldInput();
        Response::html($html);
    }

    public function registerBrand(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput($input);

        if (!$this->checkRateLimit($pdo, 'register:' . sha1($request->ip()), 'register', '/register/brand')) {
            return;
        }

        $validator = new Validator();
        $validator->validate($input, [
            'full_name' => 'required|min:2|max:120',
            'brand_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'mobile_number' => 'required|mobile',
            'password' => 'required|min:8|max:100|password_strength',
            'password_confirmation' => 'required|matches:password',
            'city_id' => 'required|integer',
            'locality_id' => 'integer',
            'category_id' => 'required|integer',
        ]);

        if (($input['terms_accepted'] ?? '') !== '1') {
            $validator->addError('terms_accepted', 'You must accept the Terms & Conditions.');
        }
        if (($input['privacy_accepted'] ?? '') !== '1') {
            $validator->addError('privacy_accepted', 'You must acknowledge and accept the Privacy Policy.');
        }

        $taxonomy = new TaxonomyModel($pdo);
        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId > 0 && !$taxonomy->categoryExists($categoryId)) {
            $validator->addError('category_id', 'Please select a valid business category.');
        }

        $locationModel = new LocationModel($pdo);
        $cityId = (int) ($input['city_id'] ?? 0);
        $localityRaw = trim((string) ($input['locality_id'] ?? ''));
        $localityId = $localityRaw !== '' ? (int) $localityRaw : null;
        $resolvedLoc = $cityId > 0 ? $locationModel->resolveCityAndLocality($cityId, $localityId) : null;
        if ($cityId > 0 && $resolvedLoc === null) {
            $validator->addError('locality_id', 'Selected city or locality is invalid.');
        }

        $normalizedEmail = Sanitizer::normalizeEmail((string) ($input['email'] ?? ''));
        $normalizedMobile = Sanitizer::normalizeMobile((string) ($input['mobile_number'] ?? ''));
        $userModel = new UserModel($pdo);
        $profileModel = new ProfileModel($pdo);

        if ($normalizedEmail !== '' && $userModel->emailExists($normalizedEmail)) {
            $validator->addError('email', 'An account with this email address already exists.');
        }
        if ($normalizedMobile !== null && $profileModel->mobileExists($normalizedMobile)) {
            $validator->addError('mobile_number', 'This mobile number is already registered.');
        }

        $errors = $validator->errors();
        if ($errors !== []) {
            Session::set('_form_errors', $errors);
            Session::flash('error', 'Please review the highlighted fields and try again.');
            Response::redirect('/register/brand');
        }

        $legalMeta = (new CmsService($pdo))->legalVersionMeta();
        $marketingConsent = ($input['marketing_consent'] ?? '') === '1' ? 1 : 0;

        try {
            $userId = $userModel->registerBrand([
                'full_name' => $input['full_name'],
                'display_name' => $input['brand_name'],
                'email' => $normalizedEmail,
                'mobile_number' => $normalizedMobile,
                'password' => $input['password'],
                'category_id' => $categoryId,
                'country_id' => $resolvedLoc['country_id'] ?? null,
                'state_id' => $resolvedLoc['state_id'] ?? null,
                'city_id' => $resolvedLoc['city_id'],
                'locality_id' => $resolvedLoc['locality_id'] ?? null,
                'terms_version' => $legalMeta['terms_version'],
                'privacy_version' => $legalMeta['privacy_version'],
                'marketing_consent' => $marketingConsent,
            ]);
        } catch (PDOException $e) {
            Logger::error('Brand registration DB error', ['code' => $e->getCode()], 'auth');
            Session::flash('error', 'Unable to complete registration. Email or mobile may already be in use.');
            Response::redirect('/register/brand');
        }

        $user = $userModel->findActiveWithRoleAndProfile($userId);
        if ($user !== null) {
            Auth::login($user);
            $userModel->touchLastLogin($userId);
        }

        Session::clearOldInput();
        Logger::info('Brand registered', ['user_id' => $userId, 'ip' => $request->ip()], 'auth');
        Session::flash('success', 'Welcome to COLLABZA! Your brand account is ready. Complete your brand profile below.');
        Response::redirect('/brand/dashboard');
    }

    public function showCreatorRegister(Request $request): void
    {
        $pdo = Bootstrap::db();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $locBundle = (new LocationModel($pdo))->hierarchyBundle();
        $html = View::render('auth/register_creator', [
            'pageTitle' => 'Creator Registration — COLLABZA',
            'currentPath' => '/register/creator',
            'categories' => (new TaxonomyModel($pdo))->activeCategories(),
            'countries' => $locBundle['countries'],
            'states' => $locBundle['states'],
            'cities' => $locBundle['cities'],
            'localities' => $locBundle['localities'],
            'defaultCountryId' => $locBundle['default_country_id'],
            'creatorTypes' => $this->creatorAccountTypes(),
            'errors' => is_array($errors) ? $errors : [],
        ]);
        Session::clearOldInput();
        Response::html($html);
    }

    public function registerCreator(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput($input);

        if (!$this->checkRateLimit($pdo, 'register:' . sha1($request->ip()), 'register', '/register/creator')) {
            return;
        }

        $validator = new Validator();
        $validator->validate($input, [
            'full_name' => 'required|min:2|max:120',
            'display_name' => 'required|min:2|max:150',
            'email' => 'required|email|max:191',
            'mobile_number' => 'required|mobile',
            'password' => 'required|min:8|max:100|password_strength',
            'password_confirmation' => 'required|matches:password',
            'category_id' => 'required|integer',
            'account_type' => 'in:' . implode(',', array_keys(TaxonomyModel::creatorTypes())),
            'city_id' => 'required|integer',
            'locality_id' => 'integer',
            'bio' => 'required|min:15|max:1000',
        ]);

        if (($input['terms_accepted'] ?? '') !== '1') {
            $validator->addError('terms_accepted', 'You must accept the Terms & Conditions.');
        }
        if (($input['privacy_accepted'] ?? '') !== '1') {
            $validator->addError('privacy_accepted', 'You must acknowledge and accept the Privacy Policy.');
        }

        $taxonomy = new TaxonomyModel($pdo);
        $categoryId = (int) ($input['category_id'] ?? 0);
        if ($categoryId > 0 && !$taxonomy->categoryExists($categoryId)) {
            $validator->addError('category_id', 'Please select a valid professional category.');
        }

        $locationModel = new LocationModel($pdo);
        $cityId = (int) ($input['city_id'] ?? 0);
        $localityRaw = trim((string) ($input['locality_id'] ?? ''));
        $localityId = $localityRaw !== '' ? (int) $localityRaw : null;
        $resolvedLoc = $cityId > 0 ? $locationModel->resolveCityAndLocality($cityId, $localityId) : null;
        if ($cityId > 0 && $resolvedLoc === null) {
            $validator->addError('locality_id', 'Selected city or locality is invalid.');
        }

        $normalizedEmail = Sanitizer::normalizeEmail((string) ($input['email'] ?? ''));
        $normalizedMobile = Sanitizer::normalizeMobile((string) ($input['mobile_number'] ?? ''));
        $userModel = new UserModel($pdo);
        $profileModel = new ProfileModel($pdo);

        if ($normalizedEmail !== '' && $userModel->emailExists($normalizedEmail)) {
            $validator->addError('email', 'An account with this email address already exists.');
        }
        if ($normalizedMobile !== null && $profileModel->mobileExists($normalizedMobile)) {
            $validator->addError('mobile_number', 'This mobile number is already registered.');
        }

        $errors = $validator->errors();
        if ($errors !== []) {
            Session::set('_form_errors', $errors);
            Session::flash('error', 'Please review the highlighted fields and try again.');
            Response::redirect('/register/creator');
        }

        $accountType = trim((string) ($input['account_type'] ?? 'influencer'));
        if ($accountType === '') {
            $accountType = 'influencer';
        }

        $legalMeta = (new CmsService($pdo))->legalVersionMeta();
        $marketingConsent = ($input['marketing_consent'] ?? '') === '1' ? 1 : 0;

        try {
            $userId = $userModel->registerCreator([
                'full_name' => $input['full_name'],
                'display_name' => $input['display_name'],
                'email' => $normalizedEmail,
                'mobile_number' => $normalizedMobile,
                'password' => $input['password'],
                'category_id' => $categoryId,
                'country_id' => $resolvedLoc['country_id'] ?? null,
                'state_id' => $resolvedLoc['state_id'] ?? null,
                'city_id' => $resolvedLoc['city_id'],
                'locality_id' => $resolvedLoc['locality_id'] ?? null,
                'bio' => $input['bio'],
                'terms_version' => $legalMeta['terms_version'],
                'privacy_version' => $legalMeta['privacy_version'],
                'marketing_consent' => $marketingConsent,
            ], $accountType);
        } catch (PDOException $e) {
            Logger::error('Creator registration DB error', ['code' => $e->getCode()], 'auth');
            Session::flash('error', 'Unable to complete registration. Email or mobile may already be in use.');
            Response::redirect('/register/creator');
        }

        $user = $userModel->findActiveWithRoleAndProfile($userId);
        if ($user !== null) {
            Auth::login($user);
            $userModel->touchLastLogin($userId);
        }

        Session::clearOldInput();
        Logger::info('Creator registered', ['user_id' => $userId, 'ip' => $request->ip()], 'auth');
        Session::flash('success', 'Welcome to COLLABZA! Your creator account is created. Complete your profile to prepare for membership & KYC.');
        Response::redirect('/creator/dashboard');
    }

    public function showLogin(Request $request): void
    {
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('auth/login', [
            'pageTitle' => 'Sign In — COLLABZA',
            'currentPath' => '/login',
            'errors' => is_array($errors) ? $errors : [],
        ]);
        Session::clearOldInput();
        Response::html($html);
    }

    public function login(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        $email = Sanitizer::normalizeEmail((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        Session::flashInput(['email' => $email]);

        $rateKey = 'login:' . sha1($request->ip() . '|' . $email);
        $ipKey = 'login_ip:' . sha1($request->ip());
        $sec = Bootstrap::config('security');
        $max = (int) ($sec['rate_limits']['login']['max'] ?? 5);
        $window = (int) ($sec['rate_limits']['login']['window_seconds'] ?? 300);

        $limiter = new RateLimiter($pdo);
        if ($limiter->tooManyAttempts($rateKey, $max) || $limiter->tooManyAttempts($ipKey, $max * 3)) {
            $wait = max($limiter->remainingSeconds($rateKey), $limiter->remainingSeconds($ipKey));
            Logger::info('Login rate limit triggered', ['ip' => $request->ip()], 'security');
            Session::flash('error', "Too many login attempts. Please wait {$wait} seconds before trying again.");
            Response::redirect('/login');
        }

        $validator = new Validator();
        $validator->validate(['email' => $email, 'password' => $password], [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->errors() !== []) {
            Session::set('_form_errors', $validator->errors());
            Session::flash('error', 'Please enter a valid email address and password.');
            Response::redirect('/login');
        }

        $userModel = new UserModel($pdo);
        $user = $userModel->findByEmail($email);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $limiter->hit($rateKey, $window);
            $limiter->hit($ipKey, $window);
            Logger::info('Failed login attempt', ['ip' => $request->ip()], 'auth');
            Session::flash('error', 'Invalid email or password.');
            Response::redirect('/login');
        }

        if ((string) $user['status'] !== 'active') {
            Logger::info('Blocked login for non-active account', [
                'user_id' => (int) $user['id'],
                'status' => (string) $user['status'],
                'ip' => $request->ip(),
            ], 'security');
            Session::flash('error', 'Your account is currently suspended or inactive. Please contact support.');
            Response::redirect('/login');
        }

        $limiter->clear($rateKey);
        $limiter->clear($ipKey);
        Session::clearOldInput();

        Auth::login($user);
        $userModel->touchLastLogin((int) $user['id']);

        Logger::info('User signed in', [
            'user_id' => (int) $user['id'],
            'role' => (string) $user['role'],
            'ip' => $request->ip(),
        ], 'auth');

        Response::redirect(Auth::dashboardPath((string) $user['role']));
    }

    public function logout(Request $request): void
    {
        $userId = Auth::id();
        Auth::logout();
        if ($userId !== null) {
            Logger::info('User signed out', ['user_id' => $userId, 'ip' => $request->ip()], 'auth');
        }
        Session::flash('success', 'You have been signed out securely.');
        Response::redirect('/login');
    }

    private function checkRateLimit(\PDO $pdo, string $key, string $ruleName, string $redirectPath): bool
    {
        $sec = Bootstrap::config('security');
        $max = (int) ($sec['rate_limits'][$ruleName]['max'] ?? 5);
        $window = (int) ($sec['rate_limits'][$ruleName]['window_seconds'] ?? 600);
        $limiter = new RateLimiter($pdo);

        if ($limiter->tooManyAttempts($key, $max)) {
            $wait = $limiter->remainingSeconds($key);
            Logger::info('Rate limit exceeded', ['rule' => $ruleName, 'ip' => $_SERVER['REMOTE_ADDR'] ?? ''], 'security');
            Session::flash('error', "Too many attempts. Please wait {$wait} seconds and try again.");
            Response::redirect($redirectPath);
            return false;
        }

        $limiter->hit($key, $window);
        return true;
    }

    /**
     * @return array<string, string>
     */
    private function creatorAccountTypes(): array
    {
        return TaxonomyModel::creatorTypes();
    }
}
