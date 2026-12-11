<div class="page-head">
    <h1><?= e(t('Préférences')) ?></h1>
    <a class="btn btn-outline" href="/dashboard"><?= e(t('← Tableau de bord')) ?></a>
</div>

<div class="card preferences-card">
    <form method="post" action="/preferences">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label for="language"><?= e(t('Langue de l’interface')) ?></label>
        <select id="language" name="language" required>
            <option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>>Français</option>
            <option value="en" <?= $preferences['language'] === 'en' ? 'selected' : '' ?>>English</option>
        </select>
        <?php if (isset($errors['language'])): ?><small class="error"><?= e($errors['language']) ?></small><?php endif; ?>

        <label class="preference-toggle" for="notifications_enabled">
            <input type="checkbox" id="notifications_enabled" name="notifications_enabled" value="1"
                <?= (bool) $preferences['notifications_enabled'] ? 'checked' : '' ?>>
            <span>
                <strong><?= e(t('Activer les notifications')) ?></strong>
                <small><?= e(t('Afficher les alertes pertinentes sur le tableau de bord.')) ?></small>
            </span>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= e(t('Enregistrer')) ?></button>
        </div>
    </form>
</div>
