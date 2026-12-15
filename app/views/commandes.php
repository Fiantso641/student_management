<div class="page-head">
    <div>
        <h1><?= e(t('Commandes')) ?></h1>
        <p class="muted">Consultez et enregistrez les commandes clients.</p>
    </div>
</div>

<div class="grid">
    <section class="card stat">
        <span class="stat-number"><?= (int) ($stats['total'] ?? 0) ?></span>
        <span class="stat-label">Commandes enregistrées</span>
    </section>
    <section class="card stat">
        <span class="stat-number"><?= (int) ($stats['en_attente'] ?? 0) ?></span>
        <span class="stat-label">En attente</span>
    </section>
    <section class="card stat">
        <span class="stat-number"><?= number_format((int) ($stats['montant_total'] ?? 0), 0, ',', ' ') ?> Ar</span>
        <span class="stat-label">Montant total</span>
    </section>
</div>

<?php if (can_manage_students()): ?>
<section class="card">
    <h2>Nouvelle commande</h2>
    <form method="post" action="/commandes" data-disable-on-submit>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="grid two">
            <div>
                <label for="client">Client</label>
                <input id="client" name="client" type="text" maxlength="120" value="<?= e($commande['client'] ?? '') ?>" required>
                <?php if (isset($errors['client'])): ?><small class="error"><?= e($errors['client']) ?></small><?php endif; ?>
            </div>
            <div>
                <label for="montant">Montant (Ariary)</label>
                <input id="montant" name="montant" type="number" min="0" step="1" value="<?= e($commande['montant'] ?? '') ?>" required>
                <?php if (isset($errors['montant'])): ?><small class="error"><?= e($errors['montant']) ?></small><?php endif; ?>
            </div>
            <div>
                <label for="date_cmd">Date de la commande</label>
                <input id="date_cmd" name="date_cmd" type="date" value="<?= e($commande['date_cmd'] ?? '') ?>" required>
                <?php if (isset($errors['date_cmd'])): ?><small class="error"><?= e($errors['date_cmd']) ?></small><?php endif; ?>
            </div>
            <div>
                <label for="statut">Statut</label>
                <select id="statut" name="statut" required>
                    <?php foreach (['en_attente' => 'En attente', 'payee' => 'Payée', 'expediee' => 'Expédiée', 'annulee' => 'Annulée'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= ($commande['statut'] ?? 'en_attente') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['statut'])): ?><small class="error"><?= e($errors['statut']) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Enregistrer la commande</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="card">
    <h2>Historique des commandes</h2>
    <?php if (!$commandes): ?>
        <p class="muted">Aucune commande pour le moment.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th class="right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $row): ?>
                        <?php $statusLabels = ['en_attente' => 'En attente', 'payee' => 'Payée', 'expediee' => 'Expédiée', 'annulee' => 'Annulée']; ?>
                        <tr>
                            <td>#<?= (int) $row['id'] ?></td>
                            <td><?= e($row['client']) ?></td>
                            <td><?= e($row['date_cmd']) ?></td>
                            <td><span class="badge badge-<?= e($row['statut']) ?>"><?= e($statusLabels[$row['statut']] ?? $row['statut']) ?></span></td>
                            <td class="right"><?= number_format((int) $row['montant'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
