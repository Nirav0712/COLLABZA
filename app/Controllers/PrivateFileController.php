<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Uploader;
use App\Core\View;
use App\Models\PaymentModel;
use App\Models\PaymentSettingsModel;
use App\Models\RequirementModel;
use App\Models\VerificationModel;

/**
 * Authorized private document streaming controller.
 * Never exposes raw filesystem paths; enforces strict owner or RBAC permission checks.
 */
final class PrivateFileController
{
    /**
     * @param array<string, string> $params
     */
    public function paymentReceipt(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $pay = (new PaymentModel($pdo))->findById($id);

        if ($pay === null) {
            Response::html(View::renderSafeError(404, 'Document Not Found', 'The requested payment receipt was not found.'), 404);
            return;
        }

        $isOwner = (int) $pay['user_id'] === (int) Auth::id();
        $isAdmin = Auth::hasPermission('payments.manage');
        if (!$isOwner && !$isAdmin) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to view this payment receipt.'), 403);
            return;
        }

        $this->streamPrivate((string) ($pay['proof_file_path'] ?? ''));
    }

    /**
     * @param array<string, string> $params
     */
    public function kycDocument(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $side = strtolower((string) ($params['side'] ?? 'front'));
        if (!in_array($side, ['front', 'back'], true)) {
            Response::html(View::renderSafeError(404, 'Document Not Found', 'Invalid document side requested.'), 404);
            return;
        }

        $pdo = Bootstrap::db();
        $ver = (new VerificationModel($pdo))->findById($id);
        if ($ver === null) {
            Response::html(View::renderSafeError(404, 'Document Not Found', 'The requested KYC document was not found.'), 404);
            return;
        }

        $isOwner = (int) $ver['user_id'] === (int) Auth::id();
        $isAdmin = Auth::hasPermission('verifications.manage');
        if (!$isOwner && !$isAdmin) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to view this KYC document.'), 403);
            return;
        }

        $relPath = $side === 'back' ? (string) ($ver['back_file_path'] ?? '') : (string) ($ver['front_file_path'] ?? '');
        $this->streamPrivate($relPath);
    }

    public function paymentQr(Request $request): void
    {
        if (!Auth::hasRole('creator', 'admin', 'superadmin')) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'Unauthorized access to payment QR.'), 403);
            return;
        }

        $settings = (new PaymentSettingsModel(Bootstrap::db()))->getAll();
        $this->streamPrivate((string) ($settings['payment_qr_path'] ?? ''));
    }

    /**
     * @param array<string, string> $params
     */
    public function requirementAttachment(Request $request, array $params): void
    {
        $attId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $reqModel = new RequirementModel($pdo);
        $att = $reqModel->findAttachment($attId);
        if ($att === null) {
            Response::html(View::renderSafeError(404, 'Attachment Not Found', 'The requested attachment does not exist.'), 404);
            return;
        }

        $reqId = (int) $att['requirement_id'];
        $req = $reqModel->findById($reqId);
        $uid = (int) Auth::id();
        $isBrandOwner = $req !== null && (int) $req['brand_id'] === $uid;
        $isAdmin = Auth::hasPermission('requirements.manage');
        $distStmt = $pdo->prepare("SELECT `id` FROM `lead_distributions` WHERE `requirement_id` = :rid AND `creator_id` = :cid LIMIT 1");
        $distStmt->execute([':rid' => $reqId, ':cid' => $uid]);
        $isDistributedCreator = (bool) $distStmt->fetchColumn();

        if (!$isBrandOwner && !$isAdmin && !$isDistributedCreator) {
            Response::html(View::renderSafeError(403, 'Access Denied', 'You do not have permission to access this attachment.'), 403);
            return;
        }

        $this->streamPrivate((string) ($att['file_path'] ?? ''));
    }

    private function streamPrivate(string $relativePath): void
    {
        $appCfg = Bootstrap::config('app');
        $storageDir = (string) ($appCfg['paths']['storage'] ?? '');
        $resolved = Uploader::resolvePrivateFile($relativePath, $storageDir);

        if ($resolved === null) {
            Response::html(View::renderSafeError(404, 'File Not Found', 'The requested private file does not exist.'), 404);
            return;
        }

        header('Content-Type: ' . $resolved['mime']);
        header('Content-Length: ' . filesize($resolved['path']));
        header('Content-Disposition: inline; filename="' . basename($resolved['path']) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        readfile($resolved['path']);
        exit;
    }
}
