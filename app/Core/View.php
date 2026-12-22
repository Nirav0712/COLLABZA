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
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Inter',system-ui,-apple-system,sans-serif;background:#F4F3F6;color:#17151B;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}
        .card{position:relative;overflow:hidden;background:#FFFFFF;border:1px solid #E6E3EC;border-radius:16px;padding:32px;max-width:480px;width:100%;box-shadow:0 12px 28px rgba(23,21,27,.09);text-align:center;}
        .card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#FF3B5C 0%,#FF7A1A 16.6%,#FFD52A 33.3%,#35D05A 50%,#18C7D9 66.6%,#2867E8 83.3%,#8A35D6 100%);}
        .logo{height:40px;width:auto;max-width:170px;object-fit:contain;margin:0 auto 14px;display:block;}
        .code{font-family:'Poppins',sans-serif;font-size:48px;font-weight:800;background:linear-gradient(90deg,#FF3B5C,#FF7A1A,#FFD52A,#35D05A,#18C7D9,#2867E8,#8A35D6);-webkit-background-clip:text;background-clip:text;color:transparent;margin:0 0 8px;}
        h1{font-family:'Poppins',sans-serif;font-size:20px;margin:0 0 10px;}
        p{color:#6D6875;margin:0 0 20px;line-height:1.5;}
        a{display:inline-block;background:linear-gradient(90deg,#FF3B5C 0%,#FF7A1A 16.6%,#FFD52A 33.3%,#35D05A 50%,#18C7D9 66.6%,#2867E8 83.3%,#8A35D6 100%);color:#FFFFFF;text-decoration:none;padding:11px 22px;border-radius:10px;font-weight:600;font-size:14px;box-shadow:0 4px 14px rgba(23,21,27,.14);text-shadow:0 1px 2px rgba(23,21,27,.28);transition:all 0.25s ease;}
        a:hover{filter:brightness(1.08);transform:translateY(-1px);}
        @media (prefers-color-scheme:dark){body{background:#17151B;color:#FFFFFF;}.card{background:#24212A;border-color:#353040;}p{color:#B8B2C0;}}
    </style>
</head>
<body>
    <div class="card">
        <img src="/Collabza%20Rainbow%20Camera%20Logo.png" alt="COLLABZA" class="logo">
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
