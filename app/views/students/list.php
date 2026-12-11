<div class="page-head">
    <h1><?= e(t('Liste des étudiants')) ?></h1>
    <?php if (can_manage_students()): ?>
        <a class="btn" href="/students/create">+ <?= e(t('Ajouter')) ?></a>
    <?php endif; ?>
</div>

<form method="get" action="/students" class="search filters">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Rechercher (nom, matricule, email, filière)…')) ?>">
    <select name="filiere" aria-label="<?= e(t('Filtrer par filière')) ?>">
        <option value=""><?= e(t('Toutes les filières')) ?></option>
        <?php foreach ($filieres as $option): ?>
            <option value="<?= e($option) ?>" <?= $filiere === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="niveau" aria-label="<?= e(t('Filtrer par niveau')) ?>">
        <option value=""><?= e(t('Tous les niveaux')) ?></option>
        <?php foreach (NIVEAUX as $option): ?>
            <option value="<?= e($option) ?>" <?= $niveau === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" aria-label="<?= e(t('Trier par')) ?>">
    <?php foreach (['nom' => 'Nom', 'matricule' => 'Matricule', 'prenom' => 'Prénom', 'filiere' => 'Filière', 'niveau' => 'Niveau'] as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e(t($label)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="direction" aria-label="<?= e(t('Sens du tri')) ?>">
        <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>><?= e(t('Croissant')) ?></option>
        <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>><?= e(t('Décroissant')) ?></option>
    </select>
    <button class="btn" type="submit"><?= e(t('Rechercher')) ?></button>
    <?php if ($q !== '' || $filiere !== '' || $niveau !== ''): ?>
        <a class="btn btn-outline" href="/students"><?= e(t('Réinitialiser')) ?></a>
    <?php endif; ?>
</form>

<div class="card">
    <?php if (!$students): ?>
        <p class="muted"><?= e(t('Aucun étudiant trouvé.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><?= e(t('Matricule')) ?></th>
                    <th><?= e(t('Nom')) ?></th>
                    <th><?= e(t('Prénom')) ?></th>
                    <th><?= e(t('Email')) ?></th>
                    <th><?= e(t('Date de naissance')) ?></th>
                    <th><?= e(t('Filière')) ?></th>
                    <th><?= e(t('Niveau')) ?></th>
                    <th class="right"><?= e(t('Actions')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><?= e($s['matricule']) ?></td>
                    <td><?= e($s['nom']) ?></td>
                    <td><?= e($s['prenom']) ?></td>
                    <td><?= e($s['email']) ?></td>
                    <td><?= e($s['date_naissance'] ?? '') ?></td>
                    <td><?= e($s['filiere']) ?></td>
                    <td><span class="badge"><?= e($s['niveau']) ?></span></td>
                    <td class="right">
                        <div class="actions">
                            <?php if (can_manage_students()): ?>
                                <a class="btn btn-small btn-outline" href="/students/<?= (int) $s['id'] ?>/edit"><?= e(t('Modifier')) ?></a>
                            <?php endif; ?>

                            <?php if (can_delete_students()): ?>
                                <form method="post" action="/students/<?= (int) $s['id'] ?>/delete"
                                      onsubmit="return confirm('Déplacer cet étudiant vers la corbeille ?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="btn btn-small btn-danger"><?= e(t('Supprimer')) ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <p class="muted"><?= $total ?> étudiant(s) · page <?= $page ?> sur <?= $totalPages ?></p>
        <?php if ($totalPages > 1): ?>
            <?php
            $pageParams = ['q' => $q, 'filiere' => $filiere, 'niveau' => $niveau, 'sort' => $sort, 'direction' => $direction];
            ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a class="btn btn-outline btn-small" href="/students?<?= e(http_build_query($pageParams + ['page' => $page - 1])) ?>">← Précédent</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-outline btn-small" href="/students?<?= e(http_build_query($pageParams + ['page' => $page + 1])) ?>">Suivant →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
