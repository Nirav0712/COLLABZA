<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\MembershipModel;
use App\Models\PackageModel;
use App\Models\PaymentModel;
use App\Models\PaymentSettingsModel;
use App\Models\ProfileModel;
use App\Services\MembershipService;

/**
 * Creator membership overview, package selection, offline payment submission, and history.
 */
final class MembershipController
{
    public function index(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();

        (new MembershipService($pdo))->expireDueMemberships();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $memModel = new MembershipModel($pdo);
        $payModel = new PaymentModel($pdo);

        $activeMembership = $memModel->getActiveByUser($userId);
        $latestMembership = $memModel->getLatestByUser($userId);
        $payments = $payModel->listByUser($userId);
        $history = $memModel->listHistoryByUser($userId);
        $packages = (new PackageModel($pdo))->availableForCreators();

        $displayStatus = $this->resolveDisplayStatus($activeMembership, $latestMembership, $payments);
        $remainingDays = $activeMembership !== null ? MembershipModel::remainingDays((string) $activeMembership['expiry_date']) : 0;

        $html = View::render('creator/membership', [
            'pageTitle' => 'Membership & Payments — COLLABZA',
            'currentPath' => '/creator/membership',
            'user' => $user,
            'profile' => $profile,
            'packages' => $packages,
            'activeMembership' => $activeMembership,
            'latestMembership' => $latestMembership,
            'displayStatus' => $displayStatus,
            'remainingDays' => $remainingDays,
            'payments' => $payments,
            'history' => $history,
            'hasPendingPayment' => $payModel->hasPendingForUser($userId),
        ], 'layouts/dashboard');

        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function payForm(Request $request, array $params): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $packageId = (int) ($params['packageId'] ?? 0);
        $pdo = Bootstrap::db();

        $pkg = (new PackageModel($pdo))->findById($packageId);
        if ($pkg === null || (int) $pkg['is_active'] !== 1 || (string) ($pkg['access_status'] ?? 'open') !== 'open') {
            Session::flash('error', 'Selected package is currently unavailable.');
            Response::redirect('/creator/membership');
        }

        $payModel = new PaymentModel($pdo);
        if ($payModel->hasPendingForUser($userId)) {
            Session::flash('info', 'You already have a payment pending review.');
            Response::redirect('/creator/membership');
        }

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $settingsModel = new PaymentSettingsModel($pdo);
        $paySettings = $settingsModel->getAll();
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $html = View::render('creator/membership_pay', [
            'pageTitle' => 'Manual Payment Submission — COLLABZA',
            'currentPath' => '/creator/membership',
            'user' => $user,
            'profile' => $profile,
            'package' => $pkg,
            'paySettings' => $paySettings,
            'hasBank' => $settingsModel->hasBankTransfer($paySettings),
            'hasUpi' => $settingsModel->hasUpi($paySettings),
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function submitPayment(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $input = $request->all();
        $packageId = (int) ($input['package_id'] ?? 0);
        Session::flashInput($input);

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $res = (new MembershipService($pdo))->submitPayment(
            $userId,
            $packageId,
            $input,
            $_FILES['receipt'] ?? null,
            (string) $appCfg['paths']['storage'],
            (array) ($secCfg['uploads'] ?? [])
        );

        if (!$res['ok']) {
            Session::set('_form_errors', $res['errors'] ?? []);
            Session::flash('error', 'Please review the payment submission errors below.');
            Response::redirect('/creator/membership/pay/' . $packageId);
        }

        Session::clearOldInput();
        Session::flash('success', 'Manual payment proof submitted! Your membership will activate after admin verification.');
        Response::redirect('/creator/membership');
    }

    /**
     * @param array<string, mixed>|null $active
     * @param array<string, mixed>|null $latest
     * @param array<int, array<string, mixed>> $payments
     */
    private function resolveDisplayStatus(?array $active, ?array $latest, array $payments): string
    {
        if ($active !== null) {
            return 'Active';
        }
        foreach ($payments as $p) {
            if (in_array((string) $p['status'], ['pending', 'under_review'], true)) {
                return 'Payment Pending';
            }
        }
        if ($latest !== null) {
            $st = (string) $latest['status'];
            if ($st === 'expired') {
                return 'Expired';
            }
            if ($st === 'suspended') {
                return 'Suspended';
            }
        }
        if ($payments !== [] && (string) $payments[0]['status'] === 'rejected') {
            return 'Rejected';
        }
        return 'Not Purchased';
    }
}
