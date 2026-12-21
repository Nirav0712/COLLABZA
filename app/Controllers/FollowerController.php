<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\FollowerModel;
use App\Services\FollowerService;
use Throwable;

/**
 * Authenticated Followers, Following & Follow Request management.
 */
final class FollowerController
{
    public function followers(Request $request): void
    {
        $uid = (int) Auth::id();
        $pdo = Bootstrap::db();
        $model = new FollowerModel($pdo);
        $page = max(1, (int) $request->query('page', 1));

        $html = View::render('shared/followers', [
            'pageTitle' => 'Followers & Requests — COLLABZA',
            'currentPath' => '/followers',
            'mode' => 'followers',
            'counts' => $model->countsForUser($uid),
            'pendingRequests' => $model->listPendingRequests($uid),
            'listData' => $model->listFollowers($uid, $page, 20),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    public function following(Request $request): void
    {
        $uid = (int) Auth::id();
        $pdo = Bootstrap::db();
        $model = new FollowerModel($pdo);
        $page = max(1, (int) $request->query('page', 1));

        $html = View::render('shared/followers', [
            'pageTitle' => 'Following — COLLABZA',
            'currentPath' => '/following',
            'mode' => 'following',
            'counts' => $model->countsForUser($uid),
            'pendingRequests' => [],
            'listData' => $model->listFollowing($uid, $page, 20),
        ], 'layouts/dashboard');
        Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function follow(Request $request, array $params): void
    {
        $actorId = (int) Auth::id();
        $targetId = (int) ($params['userId'] ?? 0);
        $pdo = Bootstrap::db();

        try {
            $res = (new FollowerService($pdo))->follow($actorId, $targetId);
            Session::flash('success', $res['message']);
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }

        Response::redirect($this->safeBack($request, '/following'));
    }

    /**
     * @param array<string, string> $params
     */
    public function unfollow(Request $request, array $params): void
    {
        $actorId = (int) Auth::id();
        $targetId = (int) ($params['userId'] ?? 0);
        $pdo = Bootstrap::db();

        (new FollowerService($pdo))->cancelOrUnfollow($actorId, $targetId);
        Session::flash('success', 'Updated follow status.');
        Response::redirect($this->safeBack($request, '/following'));
    }

    /**
     * @param array<string, string> $params
     */
    public function acceptRequest(Request $request, array $params): void
    {
        $this->handleRequestDecision((int) ($params['id'] ?? 0), 'accepted');
    }

    /**
     * @param array<string, string> $params
     */
    public function rejectRequest(Request $request, array $params): void
    {
        $this->handleRequestDecision((int) ($params['id'] ?? 0), 'rejected');
    }

    /**
     * @param array<string, string> $params
     */
    public function removeFollower(Request $request, array $params): void
    {
        $ownerId = (int) Auth::id();
        $followerId = (int) ($params['userId'] ?? 0);
        (new FollowerService(Bootstrap::db()))->removeFollower($ownerId, $followerId);
        Session::flash('success', 'Follower removed.');
        Response::redirect('/followers');
    }

    private function handleRequestDecision(int $followId, string $decision): void
    {
        try {
            (new FollowerService(Bootstrap::db()))->respondToRequest($followId, (int) Auth::id(), $decision);
            Session::flash('success', $decision === 'accepted' ? 'Follow request accepted.' : 'Follow request declined.');
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/followers');
    }

    private function safeBack(Request $request, string $fallback): string
    {
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $path = (string) parse_url($ref, PHP_URL_PATH);
        if ($path !== '' && str_starts_with($path, '/') && !str_starts_with($path, '//')) {
            return $path;
        }
        return $fallback;
    }
}
