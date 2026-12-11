<div class="page-head">
    <h1><?= e(t('Journal des actions')) ?></h1>
    <a class="btn btn-outline" href="/dashboard"><?= e(t('← Tableau de bord')) ?></a>
</div>

<form method="get" action="/admin/journal" class="search filters">
    <select name="action" aria-label="Filtrer par action">
        <option value=""><?= e(t('Toutes les actions')) ?></option>
        <?php foreach ($actions as $option): ?>
            <option value="<?= e($option) ?>" <?= $action === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="search" name="actor" value="<?= e($actor) ?>" placeholder="<?= e(t('Utilisateur')) ?>">
    <label class="inline-label" for="from"><?= e(t('Du')) ?></label>
    <input id="from" type="date" name="from" value="<?= e($from) ?>">
    <label class="inline-label" for="to"><?= e(t('Au')) ?></label>
    <input id="to" type="date" name="to" value="<?= e($to) ?>">
    <button class="btn" type="submit"><?= e(t('Filtrer')) ?></button>
    <a class="btn btn-outline" href="/admin/journal"><?= e(t('Réinitialiser')) ?></a>
</form>

<div class="card">
    <?php if (!$logs): ?>
        <p class="muted"><?= e(t('Aucune action ne correspond à ces filtres.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('Date')) ?></th><th><?= e(t('Utilisateur')) ?></th><th><?= e(t('Action')) ?></th>
                        <th><?= e(t('Élément')) ?></th><th>ID</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e($log['created_at']) ?></td>
                        <td><?= e($log['actor_username']) ?></td>
                        <td><span class="badge"><?= e($log['action']) ?></span></td>
                        <td><?= e($log['entity'] ?? '—') ?></td>
                        <td><?= $log['entity_id'] === null ? '—' : (int) $log['entity_id'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted"><?= $total ?> action(s) · page <?= $page ?> sur <?= $totalPages ?></p>
        <?php if ($totalPages > 1): ?>
            <?php $pageParams = ['action' => $action, 'actor' => $actor, 'from' => $from, 'to' => $to]; ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a class="btn btn-outline btn-small" href="/admin/journal?<?= e(http_build_query($pageParams + ['page' => $page - 1])) ?>">← Précédent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-outline btn-small" href="/admin/journal?<?= e(http_build_query($pageParams + ['page' => $page + 1])) ?>">Suivant →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
