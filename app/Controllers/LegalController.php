<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\CmsService;

/**
 * Serves standalone CMS-managed Legal Pages: /terms, /privacy, and /cookie-policy.
 */
final class LegalController
{
    public function terms(Request $request): void
    {
        $this->renderDocument('legal_terms', '/terms', 'Terms & Conditions — COLLABZA');
    }

    public function privacy(Request $request): void
    {
        $this->renderDocument('legal_privacy', '/privacy', 'Privacy Policy — COLLABZA');
    }

    public function cookies(Request $request): void
    {
        $this->renderDocument('legal_cookies', '/cookie-policy', 'Cookie Policy — COLLABZA');
    }

    private function renderDocument(string $pageKey, string $currentPath, string $fallbackTitle): void
    {
        $preview = (($_GET['cms_preview'] ?? '') === '1') && (Auth::hasPermission('cms.view') || Auth::hasPermission('legal.manage'));
        $cms = new CmsService(Bootstrap::db());
        $data = $cms->pageData($pageKey, $preview);
        $doc = $data['document'] ?? [];
        $extra = is_array($doc['extra'] ?? null) ? $doc['extra'] : [];

        Response::html(View::render('public/legal', [
            'pageTitle' => (trim((string) ($doc['title'] ?? '')) ?: $fallbackTitle) . ' — COLLABZA',
            'metaDescription' => (string) ($doc['subtitle'] ?? 'Official COLLABZA legal documentation.'),
            'currentPath' => $currentPath,
            'doc' => $doc,
            'version' => (string) ($extra['version'] ?? 'v1.0'),
            'effectiveDate' => (string) ($extra['effective_date'] ?? 'Pending Owner Review'),
            'reviewNotice' => (string) ($extra['review_notice'] ?? ''),
        ]));
    }
}
