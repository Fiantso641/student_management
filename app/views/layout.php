<?php
$config = Flight::get('config');
$flash  = pull_flash();
$uri    = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$isList = $uri === '/students' || (str_starts_with($uri, '/students/') && str_ends_with($uri, '/edit'));
?>
<!DOCTYPE html>
<html lang="<?= current_language() === 'en' ? 'en' : 'fr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t($title)) ?> — <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="/css/style.css?v=4">
</head>
<body<?= is_logged() ? '' : ' class="login-page"' ?>>

<?php if (is_logged()): ?>
<nav class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="/dashboard">
            <span class="brand-mark" aria-hidden="true">G</span>
            <span><?= e($config['app_name']) ?></span>
        </a>
        <ul>
            <li><a class="<?= str_starts_with($uri, '/dashboard') ? 'active' : '' ?>" href="/dashboard"><?= e(t('Tableau de bord')) ?></a></li>
            <li><a class="<?= $isList ? 'active' : '' ?>" href="/students"><?= e(t('Étudiants')) ?></a></li>
            <li><a class="<?= $uri === '/commandes' ? 'active' : '' ?>" href="/commandes"><?= e(t('Commandes')) ?></a></li>
            <?php if (can_manage_students()): ?>
                <li><a class="<?= $uri === '/students/create' ? 'active' : '' ?>" href="/students/create"><?= e(t('Ajouter')) ?></a></li>
                <li><a class="<?= $uri === '/students/trash' ? 'active' : '' ?>" href="/students/trash"><?= e(t('Corbeille')) ?></a></li>
            <?php endif; ?>
            <?php if (can_delete_students()): ?>
                <li><a class="<?= $uri === '/admin/journal' ? 'active' : '' ?>" href="/admin/journal"><?= e(t('Journal des actions')) ?></a></li>
            <?php endif; ?>
            <li><a class="<?= $uri === '/profile' ? 'active' : '' ?>" href="/profile"><?= e(t('Mon profil')) ?></a></li>
            <li><a class="<?= $uri === '/preferences' ? 'active' : '' ?>" href="/preferences"><?= e(t('Préférences')) ?></a></li>
        </ul>
        <div class="user">
            <?php $initial = strtoupper(substr((string) ($_SESSION['username'] ?? 'A'), 0, 1)); ?>
            <span class="user-avatar"><?= e($initial) ?></span>
            <span class="user-meta">
                <strong><?= e($_SESSION['username'] ?? '') ?></strong>
                <small><?= e(ucfirst(user_role())) ?> · <?= e($config['etu']) ?></small>
            </span>
            <form method="post" action="/logout">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button class="btn btn-small btn-outline" type="submit"><?= e(t('Déconnexion')) ?></button>
            </form>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e(t($flash['message'])) ?></div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <?= e($config['app_name']) ?> — <?= e($config['etu']) ?>
</footer>

</body>
</html>
