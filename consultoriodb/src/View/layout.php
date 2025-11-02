<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>ConsultorioDB</title>
    <?php $baseCss = __DIR__ . '/../../assets/css/base.css'; ?>
    <?php $styleCss = __DIR__ . '/../../assets/css/style.css'; ?>
    <link rel="stylesheet" href="assets/css/base.css?v=<?= file_exists($baseCss) ? filemtime($baseCss) : time() ?>">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= file_exists($styleCss) ? filemtime($styleCss) : time() ?>">
    <?php if (!empty($currentView) && $currentView === 'login'): ?>
        <?php $loginCss = __DIR__ . '/../assets/css/login.css'; ?>
        <link rel="stylesheet" href="/../assets/css/login.css?v=<?= file_exists($loginCss) ? filemtime($loginCss) : time() ?>">
    <?php endif; ?>
    <?php if (!empty($_SESSION['user_id'])): ?>
        <?php $navCss = __DIR__ . '/../../assets/css/navbar.css'; ?>
        <link rel="stylesheet" href="assets/css/navbar.css?v=<?= file_exists($navCss) ? filemtime($navCss) : time() ?>">
    <?php endif; ?>
    <?php if (!empty($currentView)): ?>
        <?php $moduleCss = __DIR__ . '/../../assets/css/modules/' . $currentView . '.css'; ?>
        <?php if (file_exists($moduleCss)): ?>
            <link rel="stylesheet" href="assets/css/modules/<?= $currentView ?>.css?v=<?= file_exists($moduleCss) ? filemtime($moduleCss) : time() ?>">
        <?php else:
            // fallback: if view is like 'module/name', try 'module.css' as well
            $parts = explode('/', $currentView);
            $moduleName = $parts[0] ?? $currentView;
            $moduleCss2 = __DIR__ . '/../../assets/css/modules/' . $moduleName . '.css';
            if (file_exists($moduleCss2)): ?>
                <link rel="stylesheet" href="assets/css/modules/<?= $moduleName ?>.css?v=<?= file_exists($moduleCss2) ? filemtime($moduleCss2) : time() ?>">
        <?php   endif;
        endif; ?>
    <?php endif; ?>
    <!-- DEBUG: currentView=<?= htmlspecialchars($currentView ?? ''); ?> | logged=<?= !empty($_SESSION['user_id']) ? '1' : '0' ?> | navCssExists=<?= file_exists(__DIR__ . '/../../assets/css/navbar.css') ? '1' : '0' ?> | moduleCssExists=<?= isset($moduleCss) && file_exists($moduleCss) ? '1' : '0' ?> -->
</head>
<body>
<?php $logged = !empty($_SESSION['user_id']); ?>
<?php if (!empty($currentView) && $currentView === 'login'): ?>
    <?php require $viewFile; ?>
<?php else: ?>
    <div class="container" style="max-width:<?= $logged ? '1100px' : '960px' ?>; margin:<?= $logged ? '28px auto' : '28px auto' ?>;">
        <?php if ($logged): ?>
            <?php require __DIR__ . '/partials/navbar.php'; ?>
        <?php endif; ?>
        <?php require $viewFile; ?>
    </div>
<?php endif; ?>
</body>
</html>
