<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\View;
use App\Models\MembershipModel;
use App\Models\PackageModel;
use App\Models\PaymentModel;
use App\Models\PaymentSettingsModel;
use App\Models\VerificationModel;
use App\Services\AdminLogService;
use App\Services\KycService;
use App\Services\MembershipService;

/**
 * RBAC-enforced Admin console for Membership Packages, Manual Payments, Payment Settings, and KYC Review.
 */
final class AdminMembershipController
{
    public function packages(Request $request): void
    {
        $pdo = Bootstrap::db();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('admin/packages', [
            'pageTitle' => 'Membership Packages — Admin — COLLABZA',
            'currentPath' => '/admin/packages',
            'user' => Auth::user(),
            'profile' => [],
            'packages' => (new PackageModel($pdo))->allForAdmin(),
            'rankSlabs' => PackageModel::RANK_SLABS,
            'accessStatuses' => PackageModel::ACCESS_STATUSES,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function storePackage(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput($input);

        $validator = new Validator();
        $validator->validate($input, [
            'name' => 'required|min:2|max:120',
            'rank_slab' => 'required|in:' . implode(',', array_keys(PackageModel::RANK_SLABS)),
            'price' => 'required|numeric',
            'duration_days' => 'required|integer',
            'access_status' => 'required|in:' . implode(',', array_keys(PackageModel::ACCESS_STATUSES)),
            'sort_order' => 'integer',
            'description' => 'max:1000',
        ]);

        if (is_numeric($input['price'] ?? null) && (float) $input['price'] < 0) {
            $validator->addError('price', 'Package price cannot be negative.');
        }
        if (is_numeric($input['duration_days'] ?? null) && (int) $input['duration_days'] < 1) {
            $validator->addError('duration_days', 'Validity duration must be at least 1 day.');
        }

        if ($validator->errors() !== []) {
            Session::set('_form_errors', $validator->errors());
            Session::flash('error', 'Please fix the package form errors.');
            Response::redirect('/admin/packages');
        }

        $pkgId = (new PackageModel($pdo))->create([
            'name' => $input['name'],
            'rank_slab' => $input['rank_slab'],
            'price' => $input['price'],
            'duration_days' => (int) $input['duration_days'],
            'description' => $input['description'] ?? '',
            'features_text' => $input['features_text'] ?? '',
            'is_active' => ($input['is_active'] ?? '') === '1',
            'is_visible' => ($input['is_visible'] ?? '') === '1',
            'access_status' => $input['access_status'],
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);

        (new AdminLogService($pdo))->record((int) Auth::id(), 'package.created', 'membership_package', $pkgId, [
            'name' => (string) $input['name'],
            'price' => (float) $input['price'],
        ], $request->ip());

        Session::clearOldInput();
        Session::flash('success', 'Membership package created.');
        Response::redirect('/admin/packages');
    }

    /**
     * @param array<string, string> $params
     */
    public function updatePackage(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $pkgModel = new PackageModel($pdo);
        $existing = $pkgModel->findById($id);
        if ($existing === null) {
            Response::html(View::renderSafeError(404, 'Not Found', 'Membership package not found.'), 404);
            return;
        }

        $input = $request->all();
        $validator = new Validator();
        $validator->validate($input, [
            'name' => 'required|min:2|max:120',
            'rank_slab' => 'required|in:' . implode(',', array_keys(PackageModel::RANK_SLABS)),
            'price' => 'required|numeric',
            'duration_days' => 'required|integer',
            'access_status' => 'required|in:' . implode(',', array_keys(PackageModel::ACCESS_STATUSES)),
            'sort_order' => 'integer',
        ]);

        if (is_numeric($input['price'] ?? null) && (float) $input['price'] < 0) {
            $validator->addError('price', 'Price cannot be negative.');
        }
        if (is_numeric($input['duration_days'] ?? null) && (int) $input['duration_days'] < 1) {
            $validator->addError('duration_days', 'Duration must be >= 1 day.');
        }

        if ($validator->errors() !== []) {
            Session::flash('error', implode(' ', $validator->errors()));
            Response::redirect('/admin/packages');
        }

        $pkgModel->update($id, [
            'name' => $input['name'],
            'rank_slab' => $input['rank_slab'],
            'price' => $input['price'],
            'duration_days' => (int) $input['duration_days'],
            'description' => $input['description'] ?? '',
            'features_text' => $input['features_text'] ?? '',
            'is_active' => ($input['is_active'] ?? '') === '1',
            'is_visible' => ($input['is_visible'] ?? '') === '1',
            'access_status' => $input['access_status'],
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ]);

        (new AdminLogService($pdo))->record((int) Auth::id(), 'package.updated', 'membership_package', $id, [
            'old_price' => $existing['price'],
            'new_price' => (float) $input['price'],
        ], $request->ip());

        Session::flash('success', 'Package updated (historical payment snapshots preserved).');
        Response::redirect('/admin/packages');
    }

    /**
     * @param array<string, string> $params
     */
    public function togglePackage(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        (new PackageModel($pdo))->toggleActive($id);
        (new AdminLogService($pdo))->record((int) Auth::id(), 'package.toggled', 'membership_package', $id, [], $request->ip());
        Session::flash('success', 'Package activation status updated.');
        Response::redirect('/admin/packages');
    }

    public function paymentSettings(Request $request): void
    {
        $pdo = Bootstrap::db();
        $settings = (new PaymentSettingsModel($pdo))->getAll();

        $html = View::render('admin/payment_settings', [
            'pageTitle' => 'Manual Payment Settings — Admin — COLLABZA',
            'currentPath' => '/admin/payment-settings',
            'user' => Auth::user(),
            'profile' => [],
            'settings' => $settings,
        ], 'layouts/dashboard');

        Response::html($html);
    }

    public function savePaymentSettings(Request $request): void
    {
        $pdo = Bootstrap::db();
        $input = $request->all();
        $model = new PaymentSettingsModel($pdo);
        $existing = $model->getAll();

        $values = [
            'payment_bank_holder' => (string) ($input['payment_bank_holder'] ?? ''),
            'payment_bank_name' => (string) ($input['payment_bank_name'] ?? ''),
            'payment_account_number' => (string) ($input['payment_account_number'] ?? ''),
            'payment_ifsc' => strtoupper((string) ($input['payment_ifsc'] ?? '')),
            'payment_upi_id' => (string) ($input['payment_upi_id'] ?? ''),
            'payment_instructions' => (string) ($input['payment_instructions'] ?? ''),
            'payment_support_info' => (string) ($input['payment_support_info'] ?? ''),
            'payment_qr_path' => (string) ($existing['payment_qr_path'] ?? ''),
        ];

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $storageDir = (string) $appCfg['paths']['storage'];

        if (isset($_FILES['payment_qr']) && (int) ($_FILES['payment_qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Uploader::storePrivateDocument(
                $_FILES['payment_qr'],
                $storageDir,
                'payment_qr',
                (int) ($secCfg['uploads']['max_image_bytes'] ?? (5 * 1024 * 1024)),
                (array) ($secCfg['uploads']['allowed_image_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png'])
            );
            if (!$up['ok']) {
                Session::flash('error', (string) ($up['error'] ?? 'Invalid QR image.'));
                Response::redirect('/admin/payment-settings');
            }
            if (!empty($existing['payment_qr_path'])) {
                Uploader::deletePrivateFile((string) $existing['payment_qr_path'], $storageDir);
            }
            $values['payment_qr_path'] = (string) $up['path'];
        }

        $model->save($values, (int) Auth::id());
        (new AdminLogService($pdo))->record((int) Auth::id(), 'payment_settings.updated', 'platform_settings', null, [], $request->ip());

        Session::flash('success', 'Manual payment instructions updated.');
        Response::redirect('/admin/payment-settings');
    }

    public function payments(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'status' => trim((string) $request->query('status', '')),
            'q' => trim((string) $request->query('q', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];

        $payModel = new PaymentModel($pdo);
        $memModel = new MembershipModel($pdo);

        $html = View::render('admin/payments', [
            'pageTitle' => 'Manual Payments Review — Admin — COLLABZA',
            'currentPath' => '/admin/payments',
            'user' => Auth::user(),
            'profile' => [],
            'payments' => $payModel->listForAdmin($filters),
            'pendingCount' => $payModel->countPending(),
            'memSummary' => $memModel->countSummary(),
            'filters' => $filters,
        ], 'layouts/dashboard');

        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function paymentDetail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $payment = (new PaymentModel($pdo))->findById($id);
        if ($payment === null) {
            Response::html(View::renderSafeError(404, 'Not Found', 'Payment submission not found.'), 404);
            return;
        }

        $memModel = new MembershipModel($pdo);
        $html = View::render('admin/payment_detail', [
            'pageTitle' => 'Review Payment #' . $id . ' — Admin — COLLABZA',
            'currentPath' => '/admin/payments',
            'user' => Auth::user(),
            'profile' => [],
            'payment' => $payment,
            'creatorActiveMembership' => $memModel->getActiveByUser((int) $payment['user_id']),
            'creatorHistory' => $memModel->listHistoryByUser((int) $payment['user_id']),
        ], 'layouts/dashboard');

        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function markUnderReview(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $res = (new MembershipService(Bootstrap::db()))->markUnderReview(
            $id,
            (int) Auth::id(),
            (string) $request->input('admin_remarks', ''),
            $request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Payment marked as Under Review.' : (string) $res['error']);
        Response::redirect('/admin/payments/' . $id);
    }

    /**
     * @param array<string, string> $params
     */
    public function approvePayment(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $res = (new MembershipService(Bootstrap::db()))->approvePayment(
            $id,
            (int) Auth::id(),
            (string) $request->input('admin_remarks', ''),
            $request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Payment approved and creator membership activated!' : (string) $res['error']);
        Response::redirect('/admin/payments/' . $id);
    }

    /**
     * @param array<string, string> $params
     */
    public function rejectPayment(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $res = (new MembershipService(Bootstrap::db()))->rejectPayment(
            $id,
            (int) Auth::id(),
            (string) $request->input('rejection_reason', ''),
            (string) $request->input('admin_remarks', ''),
            $request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Payment rejected.' : (string) $res['error']);
        Response::redirect('/admin/payments/' . $id);
    }

    public function kycList(Request $request): void
    {
        $pdo = Bootstrap::db();
        $filters = [
            'status' => trim((string) $request->query('status', '')),
            'q' => trim((string) $request->query('q', '')),
        ];

        $verModel = new VerificationModel($pdo);
        $html = View::render('admin/kyc_list', [
            'pageTitle' => 'KYC Verification Queue — Admin — COLLABZA',
            'currentPath' => '/admin/kyc',
            'user' => Auth::user(),
            'profile' => [],
            'verifications' => $verModel->listForAdmin($filters),
            'pendingCount' => $verModel->countPending(),
            'documentTypes' => VerificationModel::DOCUMENT_TYPES,
            'filters' => $filters,
        ], 'layouts/dashboard');

        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function kycDetail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $verModel = new VerificationModel($pdo);
        $verification = $verModel->findById($id);
        if ($verification === null) {
            Response::html(View::renderSafeError(404, 'Not Found', 'KYC submission not found.'), 404);
            return;
        }

        $html = View::render('admin/kyc_detail', [
            'pageTitle' => 'Review KYC #' . $id . ' — Admin — COLLABZA',
            'currentPath' => '/admin/kyc',
            'user' => Auth::user(),
            'profile' => [],
            'verification' => $verification,
            'documentTypes' => VerificationModel::DOCUMENT_TYPES,
            'allSubmissions' => $verModel->listByUser((int) $verification['user_id']),
            'reviewHistory' => $verModel->reviewHistoryByUser((int) $verification['user_id']),
        ], 'layouts/dashboard');

        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function reviewKycAction(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $decision = (string) ($params['decision'] ?? '');
        $res = (new KycService(Bootstrap::db()))->reviewKyc(
            $id,
            (int) Auth::id(),
            $decision,
            (string) $request->input('reason', ''),
            (string) $request->input('admin_remarks', ''),
            $request->ip()
        );
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'KYC status updated to ' . ucwords(str_replace('_', ' ', $decision)) . '.' : (string) $res['error']);
        Response::redirect('/admin/kyc/' . $id);
    }

    public function memberships(Request $request): void
    {
        $pdo = Bootstrap::db();
        (new MembershipService($pdo))->expireDueMemberships();
        $statusFilter = trim((string) $request->query('status', ''));
        $memModel = new MembershipModel($pdo);

        $html = View::render('admin/memberships', [
            'pageTitle' => 'Creator Memberships — Admin — COLLABZA',
            'currentPath' => '/admin/memberships',
            'user' => Auth::user(),
            'profile' => [],
            'memberships' => $memModel->listForAdmin($statusFilter),
            'summary' => $memModel->countSummary(),
            'statusFilter' => $statusFilter,
        ], 'layouts/dashboard');

        Response::html($html);
    }
}
