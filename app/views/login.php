<div class="login-box card">
    <div class="login-brand" aria-hidden="true">G</div>
    <h1><?= e(t('Connexion')) ?></h1>
    <p class="login-subtitle"><?= e(t('Accédez à votre espace de gestion')) ?></p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/login">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label for="username"><?= e(t('Nom d’utilisateur')) ?></label>
        <input type="text" id="username" name="username"
               value="<?= e($username ?? '') ?>" required autofocus autocomplete="username">

        <label for="password"><?= e(t('Mot de passe')) ?></label>
        <input type="password" id="password" name="password" required autocomplete="current-password">

        <button type="submit" class="btn btn-block"><?= e(t('Se connecter')) ?></button>
    </form>
</div>
