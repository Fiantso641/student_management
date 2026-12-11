<h1><?= e(t('Tableau de bord')) ?></h1>

<?php if (can_manage_students() && notifications_enabled() && $trashCount > 0): ?>
    <div class="alert alert-info">
        🗑️ <?= (int) $trashCount ?>
        <?= current_language() === 'en' ? 'student(s) in the trash.' : 'étudiant(s) dans la corbeille.' ?>
        <a href="/students/trash"><?= current_language() === 'en' ? 'View the trash' : 'Consulter la corbeille' ?></a>
    </div>
<?php endif; ?>

<div class="grid">
    <div class="card stat stat-action">
        <span class="stat-number"><?= $total ?></span>
        <span class="stat-label"><?= e(t('Étudiants')) ?></span>
    </div>
    <div class="card stat">
        <span class="stat-number"><?= $nbFilieres ?></span>
        <span class="stat-label"><?= e(t('Filières')) ?></span>
    </div>
    <?php if (can_manage_students()): ?>
        <div class="card stat stat-action">
            <a class="btn" href="/students/create">+ <?= e(t('Ajouter un étudiant')) ?></a>
        </div>
    <?php endif; ?>
</div>

<div class="grid two">
    <div class="card">
        <h2><?= e(t('Par filière')) ?></h2>
        <?php if (!$parFiliere): ?>
            <p class="muted"><?= e(t('Aucune donnée.')) ?></p>
        <?php else: ?>
            <table>
                <?php foreach ($parFiliere as $row): ?>
                    <tr>
                        <td><?= e($row['filiere']) ?></td>
                        <td class="bar-cell">
                            <div class="bar" style="width: <?= $total ? round($row['nb'] / $total * 100) : 0 ?>%"></div>
                        </td>
                        <td class="right"><strong><?= (int) $row['nb'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><?= e(t('Par niveau')) ?></h2>
        <?php if (!$parNiveau): ?>
            <p class="muted"><?= e(t('Aucune donnée.')) ?></p>
        <?php else: ?>
            <table>
                <?php foreach ($parNiveau as $row): ?>
                    <tr>
                        <td><?= e($row['niveau']) ?></td>
                        <td class="right"><strong><?= (int) $row['nb'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2><?= e(t('Derniers étudiants ajoutés')) ?></h2>
    <?php if (!$recents): ?>
        <p class="muted"><?= e(t('Aucun étudiant pour le moment.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Matricule</th><th>Nom</th><th>Filière</th><th>Niveau</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recents as $s): ?>
                <tr>
                    <td><?= e($s['matricule']) ?></td>
                    <td><?= e($s['nom'] . ' ' . $s['prenom']) ?></td>
                    <td><?= e($s['filiere']) ?></td>
                    <td><span class="badge"><?= e($s['niveau']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
