<?php
$config = Flight::get('config');
$flash = pull_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=5">
</head>
<body>
<nav class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="/commandes">
            <span class="brand-mark" aria-hidden="true">C</span>
            <span><?= e($config['app_name']) ?></span>
        </a>
        <ul>
            <li><a class="active" href="/commandes">Commandes</a></li>
        </ul>
    </div>
</nav>

<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="footer"><?= e($config['app_name']) ?></footer>
</body>
</html>
