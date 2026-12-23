<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? ($appName . ' — ' . $appTagline)) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? 'COLLABZA — Where Brands Meet Creators. Verified influencers, designers, photographers, videographers, and creative agencies.') ?>">
    <?php if (!empty($metaRobots)): ?>
        <meta name="robots" content="<?= e((string) $metaRobots) ?>">
    <?php endif; ?>
    <?php if (!empty($canonicalUrl)): ?>
        <link rel="canonical" href="<?= e((string) $canonicalUrl) ?>">
        <meta property="og:url" content="<?= e((string) $canonicalUrl) ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <meta property="og:site_name" content="<?= e((string) $appName) ?>">
    <meta property="og:title" content="<?= e($ogTitle ?? ($pageTitle ?? ($appName . ' — ' . $appTagline))) ?>">
    <meta property="og:description" content="<?= e($metaDescription ?? 'COLLABZA — Where Brands Meet Creators. Verified influencers, designers, photographers, videographers, and creative agencies.') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('collabza_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches){t='dark';}if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
    <?php require dirname(__DIR__) . '/partials/navbar.php'; ?>

    <main>
        <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
        <?= $content ?>
    </main>

    <?php require dirname(__DIR__) . '/partials/footer.php'; ?>

    <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
