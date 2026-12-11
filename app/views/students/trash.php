<div class="page-head">
    <h1><?= e(t('Corbeille')) ?></h1>
    <a class="btn btn-outline" href="/students"><?= e(t('← Retour à la liste')) ?></a>
</div>

<div class="card">
    <?php if (!$students): ?>
        <p class="muted"><?= e(t('La corbeille est vide.')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('Matricule')) ?></th><th><?= e(t('Nom')) ?></th><th><?= e(t('Email')) ?></th>
                        <th><?= e(t('Supprimé le')) ?></th><th class="right"><?= e(t('Actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= e($student['matricule']) ?></td>
                        <td><?= e($student['nom'] . ' ' . $student['prenom']) ?></td>
                        <td><?= e($student['email']) ?></td>
                        <td><?= e($student['deleted_at']) ?></td>
                        <td class="right">
                            <div class="actions">
                                <form method="post" action="/students/<?= (int) $student['id'] ?>/restore">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <button type="submit" class="btn btn-small"><?= e(t('Restaurer')) ?></button>
                                </form>
                                <?php if (can_delete_students()): ?>
                                    <form method="post" action="/students/<?= (int) $student['id'] ?>/purge"
                                          onsubmit="return confirm('Supprimer définitivement cet étudiant ? Cette action est irréversible.');">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <button type="submit" class="btn btn-small btn-danger"><?= e(t('Supprimer définitivement')) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
