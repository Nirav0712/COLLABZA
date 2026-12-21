<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\ProfileModel;
use App\Models\VerificationModel;
use App\Services\KycService;

/**
 * Creator KYC identity verification submission, status tracking, and re-upload workflow.
 */
final class KycController
{
    public function index(Request $request): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];
        $pdo = Bootstrap::db();

        $profile = (new ProfileModel($pdo))->findByUserId($userId) ?? [];
        $verModel = new VerificationModel($pdo);
        $latest = $verModel->latestByUser($userId);
        $submissions = $verModel->listByUser($userId);
        $reviewHistory = $verModel->reviewHistoryByUser($userId);
        $errors = Session::get('_form_errors', []);
        Session::forget('_form_errors');

        $currentStatus = $latest !== null ? (string) $latest['status'] : 'not_submitted';
        $canSubmit = in_array($currentStatus, ['not_submitted', 'rejected', 'reupload_required'], true);

        $html = View::render('creator/kyc', [
            'pageTitle' => 'KYC Identity Verification — COLLABZA',
            'currentPath' => '/creator/kyc',
            'user' => $user,
            'profile' => $profile,
            'latest' => $latest,
            'currentStatus' => $currentStatus,
            'canSubmit' => $canSubmit,
            'submissions' => $submissions,
            'reviewHistory' => $reviewHistory,
            'documentTypes' => VerificationModel::DOCUMENT_TYPES,
            'errors' => is_array($errors) ? $errors : [],
        ], 'layouts/dashboard');

        Session::clearOldInput();
        Response::html($html);
    }

    public function submit(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();
        $input = $request->all();
        Session::flashInput([
            'document_type' => $input['document_type'] ?? '',
            'confirmation_accepted' => $input['confirmation_accepted'] ?? '',
        ]);

        $appCfg = Bootstrap::config('app');
        $secCfg = Bootstrap::config('security');
        $res = (new KycService($pdo))->submitKyc(
            $userId,
            $input,
            $_FILES['front_file'] ?? null,
            $_FILES['back_file'] ?? null,
            (string) $appCfg['paths']['storage'],
            (array) ($secCfg['uploads'] ?? [])
        );

        if (!$res['ok']) {
            Session::set('_form_errors', $res['errors'] ?? []);
            Session::flash('error', 'Please review the KYC submission errors below.');
            Response::redirect('/creator/kyc');
        }

        Session::clearOldInput();
        Session::flash('success', 'KYC documents uploaded securely and submitted for admin review.');
        Response::redirect('/creator/kyc');
    }
}
