<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\BlogService;

/**
 * Public Blog Listing, Article Details & Dynamic XML Sitemap Controller.
 * Blogs are accessible via Footer navigation only (never header nav).
 */
final class BlogController
{
    public function index(Request $request): void
    {
        $pdo = Bootstrap::db();
        $svc = new BlogService($pdo);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => trim((string) $request->query('category', '')),
            'tag' => trim((string) $request->query('tag', '')),
        ];
        $page = max(1, (int) $request->query('page', 1));
        $result = $svc->publicPosts($filters, $page, 9);

        Response::html(View::render('public/blog_index', [
            'pageTitle' => 'COLLABZA Blog — Creator Insights, Marketing & Platform Guides',
            'metaDescription' => 'Read articles, campaign playbooks, creator ranking tips, and official announcements from COLLABZA.',
            'currentPath' => '/blog',
            'filters' => $filters,
            'categories' => $svc->categories(true),
            'featured' => ($filters['q'] === '' && $filters['category'] === '' && $filters['tag'] === '' && $page === 1)
                ? $svc->featuredPosts(3)
                : [],
            'posts' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
        ]));
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $svc = new BlogService(Bootstrap::db());
        $post = $svc->findPublicBySlug($slug, true);
        if (!$post) {
            Response::html(View::renderSafeError(404, 'Article Not Found', 'This blog article does not exist or is no longer published.'), 404);
            return;
        }

        $baseUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');
        $articleUrl = $baseUrl . '/blog/' . rawurlencode((string) $post['slug']);
        $canonical = !empty($post['canonical_url']) ? (string) $post['canonical_url'] : $articleUrl;
        $related = $svc->relatedPosts((int) $post['id'], !empty($post['category_id']) ? (int) $post['category_id'] : null, 3);

        Response::html(View::render('public/blog_detail', [
            'pageTitle' => (trim((string) ($post['seo_title'] ?? '')) ?: (string) $post['title']) . ' — COLLABZA Blog',
            'metaDescription' => trim((string) ($post['seo_description'] ?? '')) ?: (string) ($post['excerpt'] ?? ''),
            'canonicalUrl' => $canonical,
            'currentPath' => '/blog',
            'post' => $post,
            'articleUrl' => $articleUrl,
            'related' => $related,
        ]));
    }

    public function sitemap(Request $request): void
    {
        $baseUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');
        $entries = (new BlogService(Bootstrap::db()))->sitemapEntries($baseUrl);

        header('Content-Type: application/xml; charset=utf-8');
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($entries as $entry) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars((string) $entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            if (!empty($entry['lastmod'])) {
                $xml .= '    <lastmod>' . htmlspecialchars((string) $entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";
        echo $xml;
    }

    public function robots(Request $request): void
    {
        $baseUrl = rtrim((string) (Bootstrap::config('app')['url'] ?? 'http://127.0.0.1:8080'), '/');
        header('Content-Type: text/plain; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /brand/\n";
        echo "Disallow: /creator/\n";
        echo "Disallow: /dashboard\n";
        echo "Disallow: /private/\n";
        echo "Disallow: /conversations\n";
        echo "Disallow: /notifications\n";
        echo "Disallow: /analytics\n";
        echo "Disallow: /followers\n";
        echo "Disallow: /following\n";
        echo "Disallow: /reviews\n";
        echo "Disallow: /api/\n";
        echo "\n";
        echo 'Sitemap: ' . $baseUrl . "/sitemap.xml\n";
    }
}
