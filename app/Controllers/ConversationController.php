<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\ConversationModel;
use App\Services\ConversationContactUnlockService;
use App\Services\ConversationService;
use Throwable;

/**
 * Participant-scoped Conversations & Conditional Mobile Unlock UI.
 */
final class ConversationController
{
    public function index(Request $request): void
    {
        $userId = (int) Auth::id();
        $pdo = Bootstrap::db();

        $html = View::render('shared/conversations', [
            'pageTitle' => 'Conversations — COLLABZA',
            'currentPath' => '/conversations',
            'userId' => $userId,
            'conversations' => (new ConversationModel($pdo))->forUser($userId),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $userId = (int) Auth::id();
        $convId = (int) ($params['id'] ?? 0);
        $pdo = Bootstrap::db();

        $convModel = new ConversationModel($pdo);
        $conv = $convModel->findForParticipant($convId, $userId);
        if ($conv === null) {
            Response::html(View::renderSafeError(403, 'Conversation Restricted', 'You do not have access to this conversation.'), 403);
            return;
        }

        $convModel->markRead($convId, $userId);
        $page = max(1, (int) $request->query('page', 1));
        $msgData = $convModel->messagesPaginated($convId, $page, 30);
        $unlock = (new ConversationContactUnlockService($pdo))->evaluateUnlock($convId, $userId);

        $isCreator = $userId === (int) $conv['creator_id'];
        $canSend = ((string) $conv['status'] === 'active') && ($isCreator || (int) $conv['creator_started'] === 1);

        $html = View::render('shared/conversation_detail', [
            'pageTitle' => 'Collaboration Chat — COLLABZA',
            'currentPath' => '/conversations',
            'userId' => $userId,
            'isCreator' => $isCreator,
            'canSend' => $canSend,
            'conversation' => $conv,
            'messagesData' => $msgData,
            'unlock' => $unlock,
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function sendMessage(Request $request, array $params): void
    {
        $userId = (int) Auth::id();
        $convId = (int) ($params['id'] ?? 0);
        $body = (string) $request->input('body', '');
        $pdo = Bootstrap::db();

        try {
            $res = (new ConversationService($pdo))->sendMessage($convId, $userId, $body);
            if ($res['unlocked_now']) {
                Session::flash('success', 'First message sent! Collaboration mobile numbers are now unlocked inside this conversation.');
            }
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect('/conversations/' . $convId);
    }
}
