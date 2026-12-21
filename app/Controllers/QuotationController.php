<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\QuotationModel;
use App\Services\ConversationService;
use App\Services\QuotationService;
use Throwable;

/**
 * Creator Quotation Submission, Revision, Withdrawal & Conversation Initiation.
 */
final class QuotationController
{
    public function index(Request $request): void
    {
        $creatorId = (int) Auth::id();
        $pdo = Bootstrap::db();

        $html = View::render('creator/quotations', [
            'pageTitle' => 'My Quotations — COLLABZA',
            'currentPath' => '/creator/quotations',
            'quotations' => (new QuotationModel($pdo))->forCreator($creatorId),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function submit(Request $request, array $params): void
    {
        $creatorId = (int) Auth::id();
        $reqId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();
        $input = $request->all();

        $res = (new QuotationService($pdo))->submitOrRevise($creatorId, $reqId, $input);
        if (!$res['ok']) {
            Session::flashInput($input);
            Session::set('_form_errors', $res['errors'] ?? []);
            Session::flash('error', $res['errors']['general'] ?? 'Please review the proposal fields.');
            Response::redirect('/creator/leads/' . $reqId);
        }

        Session::clearOldInput();
        Session::flash('success', 'Quotation submitted! You can now send the first message to start collaborating.');
        Response::redirect('/creator/leads/' . $reqId);
    }

    /**
     * @param array<string, string> $params
     */
    public function withdraw(Request $request, array $params): void
    {
        $creatorId = (int) Auth::id();
        $quotationId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        try {
            (new QuotationService($pdo))->withdraw($quotationId, $creatorId);
            Session::flash('success', 'Quotation withdrawn.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/creator/quotations');
    }

    /**
     * @param array<string, string> $params
     */
    public function startChat(Request $request, array $params): void
    {
        $creatorId = (int) Auth::id();
        $quotationId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        try {
            $convId = (new ConversationService($pdo))->openOrGetForCreator($creatorId, $quotationId);
            Response::redirect('/conversations/' . $convId);
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/creator/quotations');
        }
    }
}
