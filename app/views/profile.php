<div class="page-head">
    <h1><?= e(t('Mon profil')) ?></h1>
    <a class="btn btn-outline" href="/dashboard"><?= e(t('← Tableau de bord')) ?></a>
</div>

<div class="card">
    <form method="post" action="/profile">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label for="username">Nom d’utilisateur</label>
        <input type="text" id="username" name="username" maxlength="80" value="<?= e($username) ?>" required autocomplete="username">
        <?php if (isset($errors['username'])): ?><small class="error"><?= e($errors['username']) ?></small><?php endif; ?>

        <h2 class="section-title"><?= e(t('Changer le mot de passe')) ?></h2>
        <p class="muted"><?= e(t('Laissez ces champs vides si vous ne souhaitez pas le modifier.')) ?></p>

        <label for="current_password">Mot de passe actuel</label>
        <input type="password" id="current_password" name="current_password" autocomplete="current-password">
        <?php if (isset($errors['current_password'])): ?><small class="error"><?= e($errors['current_password']) ?></small><?php endif; ?>

        <label for="new_password">Nouveau mot de passe (8 caractères minimum)</label>
        <input type="password" id="new_password" name="new_password" autocomplete="new-password">
        <?php if (isset($errors['new_password'])): ?><small class="error"><?= e($errors['new_password']) ?></small><?php endif; ?>

        <label for="confirm_password">Confirmer le nouveau mot de passe</label>
        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
        <?php if (isset($errors['confirm_password'])): ?><small class="error"><?= e($errors['confirm_password']) ?></small><?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn">Enregistrer</button>
        </div>
    </form>
</div>
