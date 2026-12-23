<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\InquiryService;
use RuntimeException;

/**
 * Superadmin Contact & Partnership Inquiries Management Controller.
 */
final class AdminInquiryController
{
    public function index(Request $request): void
    {
        $svc = new InquiryService(Bootstrap::db());
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => trim((string) $request->query('status', '')),
            'type' => trim((string) $request->query('type', '')),
        ];

        Response::html(View::render('admin/inquiries_list', [
            'pageTitle' => 'Contact Inquiries — Superadmin — COLLABZA',
            'currentPath' => '/admin/inquiries',
            'user' => Auth::user(),
            'profile' => [],
            'filters' => $filters,
            'inquiries' => $svc->listForAdmin($filters),
            'statuses' => InquiryService::STATUSES,
            'types' => InquiryService::INQUIRY_TYPES,
        ], 'layouts/dashboard'));
    }

    public function detail(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $svc = new InquiryService($pdo);
        $inquiry = $svc->findById($id);
        if (!$inquiry) {
            Response::html(View::renderSafeError(404, 'Inquiry Not Found', 'Inquiry record not found.'), 404);
            return;
        }
        $admins = $pdo->query("SELECT `id`, `full_name`, `role` FROM `users` WHERE `role` IN ('superadmin', 'admin') AND `status` = 'active' ORDER BY `full_name` ASC")->fetchAll() ?: [];

        Response::html(View::render('admin/inquiry_detail', [
            'pageTitle' => 'Inquiry ' . $inquiry['inquiry_ref'] . ' — COLLABZA',
            'currentPath' => '/admin/inquiries',
            'user' => Auth::user(),
            'profile' => [],
            'inquiry' => $inquiry,
            'notes' => $svc->notesForInquiry($id),
            'admins' => $admins,
            'statuses' => InquiryService::STATUSES,
            'types' => InquiryService::INQUIRY_TYPES,
        ], 'layouts/dashboard'));
    }

    public function update(Request $request, array $params): void
    {
        $actor = Auth::user();
        $id = (int) ($params['id'] ?? 0);
        $status = (string) $request->input('status', 'under_review');
        $assignedId = $request->input('assigned_admin_id') ? (int) $request->input('assigned_admin_id') : null;
        $note = (string) $request->input('note', '');

        try {
            (new InquiryService(Bootstrap::db()))->updateStatusAndNotes((int) $actor['id'], $id, $status, $assignedId, $note, $request->ip());
            Session::flash('success', 'Inquiry updated and logged.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/inquiries/' . $id);
    }
}
