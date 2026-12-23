<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Uploader;
use App\Core\View;
use App\Services\CmsService;
use RuntimeException;

/**
 * Superadmin Website CMS, Legal Pages & Footer Settings Governance Controller.
 */
final class AdminCmsController
{
    public function index(Request $request): void
    {
        $pageKey = (string) $request->query('page', 'home');
        if (!isset(CmsService::PAGE_LABELS[$pageKey])) {
            $pageKey = 'home';
        }
        $this->renderCms($pageKey, '/admin/cms', 'Website CMS — Admin — COLLABZA', (int) $request->query('rev_section', 0));
    }

    public function legal(Request $request): void
    {
        $pageKey = (string) $request->query('page', 'legal_terms');
        if (!in_array($pageKey, ['legal_terms', 'legal_privacy', 'legal_cookies'], true)) {
            $pageKey = 'legal_terms';
        }
        $this->renderCms($pageKey, '/admin/legal', 'Legal Pages CMS — Admin — COLLABZA', (int) $request->query('rev_section', 0));
    }

    public function footer(Request $request): void
    {
        $this->renderCms('footer', '/admin/footer', 'Footer Settings — Admin — COLLABZA', (int) $request->query('rev_section', 0));
    }

    public function save(Request $request): void
    {
        $actor = Auth::user();
        $pdo = Bootstrap::db();
        $svc = new CmsService($pdo);
        $pageKey = (string) $request->input('page_key', 'home');
        $sectionKey = (string) $request->input('section_key', '');
        $mode = ((string) $request->input('action_mode', 'publish')) === 'draft' ? 'draft' : 'publish';
        $returnPath = (string) $request->input('return_path', '/admin/cms');
        if (!in_array($returnPath, ['/admin/cms', '/admin/legal', '/admin/footer'], true)) {
            $returnPath = '/admin/cms';
        }

        // Legal pages require legal.manage or cms.publish permission
        if (str_starts_with($pageKey, 'legal_') && !Auth::hasPermission('legal.manage') && !Auth::hasPermission('cms.publish')) {
            Response::html(View::renderSafeError(403, 'Permission Denied', 'You do not have permission to edit Legal Pages.'), 403);
            return;
        }
        if ($mode === 'publish' && !Auth::hasPermission('cms.publish') && !Auth::hasPermission('legal.manage')) {
            Response::html(View::renderSafeError(403, 'Permission Denied', 'Only authorized Superadmin / publishers can publish live CMS changes.'), 403);
            return;
        }

        $input = $request->all();
        if (isset($_FILES['section_image']) && (int) ($_FILES['section_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $secCfg = Bootstrap::config('security')['uploads'] ?? [];
            $up = Uploader::storeImage(
                $_FILES['section_image'],
                (string) Bootstrap::config('app')['paths']['uploads'],
                'cms',
                (int) ($secCfg['max_image_bytes'] ?? 5 * 1024 * 1024),
                $secCfg['allowed_image_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']
            );
            if (!$up['ok']) {
                Session::flash('error', (string) ($up['error'] ?? 'CMS image upload failed.'));
                Response::redirect($returnPath . '?page=' . rawurlencode($pageKey));
            }
            $input['image_path'] = (string) $up['path'];
        }

        try {
            $secId = $svc->saveSection(
                (int) $actor['id'],
                $pageKey,
                $sectionKey,
                $input,
                $mode,
                trim((string) $request->input('change_note', '')),
                $request->ip()
            );
            Session::flash('success', $mode === 'draft'
                ? 'Draft saved. Use Preview Draft to review before publishing.'
                : 'CMS section published and revision snapshot recorded.');
            Response::redirect($returnPath . '?page=' . rawurlencode($pageKey) . '&rev_section=' . $secId);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect($returnPath . '?page=' . rawurlencode($pageKey));
        }
    }

    public function restoreRevision(Request $request, array $params): void
    {
        $actor = Auth::user();
        $revId = (int) ($params['id'] ?? 0);
        $pageKey = (string) $request->input('page_key', 'home');
        $publishNow = ((string) $request->input('publish_now', '0')) === '1';
        $returnPath = (string) $request->input('return_path', '/admin/cms');
        if (!in_array($returnPath, ['/admin/cms', '/admin/legal', '/admin/footer'], true)) {
            $returnPath = '/admin/cms';
        }

        try {
            $secId = (new CmsService(Bootstrap::db()))->restoreRevision(
                (int) $actor['id'],
                $revId,
                $publishNow && Auth::hasPermission('cms.publish'),
                $request->ip()
            );
            Session::flash('success', $publishNow
                ? 'Previous revision restored and published live.'
                : 'Previous revision restored as draft for review.');
            Response::redirect($returnPath . '?page=' . rawurlencode($pageKey) . '&rev_section=' . $secId);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect($returnPath . '?page=' . rawurlencode($pageKey));
        }
    }

    public function preview(Request $request): void
    {
        $pageKey = (string) $request->query('page', 'home');
        $map = [
            'home' => '/?cms_preview=1',
            'creators' => '/creators?cms_preview=1',
            'requirements' => '/requirements?cms_preview=1',
            'pricing' => '/pricing?cms_preview=1',
            'how_it_works' => '/how-it-works?cms_preview=1',
            'legal_terms' => '/terms?cms_preview=1',
            'legal_privacy' => '/privacy?cms_preview=1',
            'legal_cookies' => '/cookie-policy?cms_preview=1',
            'footer' => '/?cms_preview=1#footer',
        ];
        Response::redirect($map[$pageKey] ?? '/?cms_preview=1');
    }

    private function renderCms(string $pageKey, string $currentPath, string $title, int $revSectionId): void
    {
        $svc = new CmsService(Bootstrap::db());
        $sections = $svc->sectionsForAdmin($pageKey);
        if ($revSectionId <= 0 && !empty($sections[0]['id'])) {
            $revSectionId = (int) $sections[0]['id'];
        }
        $revisions = $revSectionId > 0 ? $svc->revisionsForSection($revSectionId, 15) : [];

        Response::html(View::render('admin/cms', [
            'pageTitle' => $title,
            'currentPath' => $currentPath,
            'user' => Auth::user(),
            'profile' => [],
            'pageKey' => $pageKey,
            'pageLabels' => CmsService::PAGE_LABELS,
            'sections' => $sections,
            'revisions' => $revisions,
            'revSectionId' => $revSectionId,
        ], 'layouts/dashboard'));
    }
}
