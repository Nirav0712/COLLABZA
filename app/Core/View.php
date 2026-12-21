<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * PHP view and layout renderer.
 */
final class View
{
    private static string $viewsPath = '';

    /** @var array<string, mixed> */
    private static array $shared = [];

    public static function init(string $viewsPath, array $shared = []): void
    {
        self::$viewsPath = rtrim($viewsPath, '/\\');
        self::$shared = $shared;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $viewFile = self::resolvePath($template);
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$template}");
        }

        $vars = array_merge(self::$shared, $data);

        ob_start();
        extract($vars, EXTR_SKIP);
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null || $layout === '') {
            return $content;
        }

        $layoutFile = self::resolvePath($layout);
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout not found: {$layout}");
        }

        ob_start();
        extract($vars, EXTR_SKIP);
        require $layoutFile;
        return (string) ob_get_clean();
    }

    public static function renderSafeError(int $code, string $title, string $message): string
    {
        $safeTitle = Sanitizer::escape($title);
        $safeMsg = Sanitizer::escape($message);
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$code} — {$safeTitle} | COLLABZA</title>
    <style>
        body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;max-width:480px;width:100%;box-shadow:0 10px 30px rgba(15,23,42,.06);text-align:center;}
        .code{font-size:48px;font-weight:800;color:#4f46e5;margin:0 0 8px;}
        h1{font-size:20px;margin:0 0 10px;}
        p{color:#475569;margin:0 0 20px;line-height:1.5;}
        a{display:inline-block;background:#0f172a;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600;font-size:14px;}
    </style>
</head>
<body>
    <div class="card">
        <div class="code">{$code}</div>
        <h1>{$safeTitle}</h1>
        <p>{$safeMsg}</p>
        <a href="/">Back to COLLABZA</a>
    </div>
</body>
</html>
HTML;
    }

    private static function resolvePath(string $template): string
    {
        $clean = str_replace(['..', '\\'], ['', '/'], trim($template, '/'));
        return self::$viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean) . '.php';
    }
}
