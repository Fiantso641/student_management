<?php
$field = fn(string $k): string => e((string) ($student[$k] ?? ''));
$err   = fn(string $k): string => isset($errors[$k]) ? '<small class="error">' . e($errors[$k]) . '</small>' : '';
$isCreate = $action === '/students';
?>
<div class="page-head">
    <h1><?= e(t($title)) ?></h1>
    <a class="btn btn-outline" href="/students"><?= e(t('← Retour à la liste')) ?></a>
</div>

<div class="card">
    <form method="post" action="<?= e($action) ?>" <?= $isCreate ? 'data-resilient-submit' : 'data-disable-on-submit' ?>>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($isCreate): ?>
            <input type="hidden" name="submission_key" value="<?= e($submissionKey ?? bin2hex(random_bytes(32))) ?>">
            <div id="network-status" class="alert alert-info" role="status" aria-live="polite" hidden></div>
            <?= $err('form') ?>
        <?php endif; ?>

        <div class="grid two">
            <div>
                <label for="matricule"><?= e(t('Matricule')) ?></label>
                <!-- TODO: adapte le format du matricule si besoin (ex: ETU000123) -->
                <input type="text" id="matricule" name="matricule" value="<?= $field('matricule') ?>" placeholder="ETU000123" required>
                <?= $err('matricule') ?>
            </div>

            <div>
                <label for="email"><?= e(t('Email')) ?></label>
                <input type="email" id="email" name="email" value="<?= $field('email') ?>" required>
                <?= $err('email') ?>
            </div>

            <div>
                <label for="date_naissance"><?= e(t('Date de naissance')) ?></label>
                <input type="date" id="date_naissance" name="date_naissance" value="<?= $field('date_naissance') ?>" required>
                <?= $err('date_naissance') ?>
            </div>

            <div>
                <label for="nom"><?= e(t('Nom')) ?></label>
                <input type="text" id="nom" name="nom" value="<?= $field('nom') ?>" required>
                <?= $err('nom') ?>
            </div>

            <div>
                <label for="prenom"><?= e(t('Prénom')) ?></label>
                <input type="text" id="prenom" name="prenom" value="<?= $field('prenom') ?>" required>
                <?= $err('prenom') ?>
            </div>

            <div>
                <label for="filiere"><?= e(t('Filière')) ?></label>
                <input type="text" id="filiere" name="filiere" value="<?= $field('filiere') ?>" placeholder="Informatique" required>
                <?= $err('filiere') ?>
            </div>

            <div>
                <label for="niveau"><?= e(t('Niveau')) ?></label>
                <select id="niveau" name="niveau" required>
                    <option value="">— Choisir —</option>
                    <?php foreach (NIVEAUX as $n): ?>
                        <option value="<?= $n ?>" <?= ($student['niveau'] ?? '') === $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $err('niveau') ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn"><?= e(t('Enregistrer')) ?></button>
            <?php if ($isCreate): ?>
                <button type="button" class="btn btn-outline" id="retry-submit" hidden><?= e(t('Réessayer')) ?></button>
            <?php endif; ?>
            <a class="btn btn-outline" href="/students"><?= e(t('Annuler')) ?></a>
        </div>
    </form>
</div>

<script>
document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submit = form.querySelector('button[type="submit"]');
        if (submit) {
            const label = submit.textContent;
            submit.disabled = true;
            submit.textContent = 'Enregistrement…';
            window.setTimeout(() => {
                submit.disabled = false;
                submit.textContent = label;
            }, 8000);
        }
    });
});

const resilientForm = document.querySelector('form[data-resilient-submit]');
if (resilientForm) {
    const status = document.getElementById('network-status');
    const retryButton = document.getElementById('retry-submit');
    const submitButton = resilientForm.querySelector('button[type="submit"]');
    const draftKey = 'student-create-draft';
    const copy = <?= json_encode(current_language() === 'en'
        ? [
            'offline' => 'You are offline. Your entries are saved in this tab. Reconnect and retry.',
            'online' => 'Connection restored. You can retry your submission.',
            'sending' => 'Saving student…',
            'retry' => 'The request could not be completed. Your entries are saved. Check your connection and retry.',
            'correct' => 'Please correct the highlighted fields.',
            'server' => 'The server could not complete the request. Your entries are saved; please retry.',
        ]
        : [
            'offline' => 'Vous êtes hors ligne. Votre saisie est conservée dans cet onglet. Reconnectez-vous puis réessayez.',
            'online' => 'Connexion rétablie. Vous pouvez réessayer l’envoi.',
            'sending' => 'Enregistrement de l’étudiant…',
            'retry' => 'La requête n’a pas abouti. Votre saisie est conservée. Vérifiez la connexion puis réessayez.',
            'correct' => 'Corrigez les champs signalés puis réessayez.',
            'server' => 'Le serveur n’a pas pu terminer la requête. Votre saisie est conservée; réessayez.',
        ],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function showStatus(message, retry = false, type = 'info') {
        status.hidden = false;
        status.className = `alert alert-${type}`;
        status.textContent = message;
        retryButton.hidden = !retry;
    }

    function saveDraft() {
        const values = {};
        resilientForm.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.name && field.name !== 'csrf') {
                values[field.name] = field.value;
            }
        });
        sessionStorage.setItem(draftKey, JSON.stringify(values));
    }

    const storedDraft = sessionStorage.getItem(draftKey);
    if (storedDraft) {
        try {
            const values = JSON.parse(storedDraft);
            Object.entries(values).forEach(([name, value]) => {
                const field = resilientForm.elements.namedItem(name);
                if (field && typeof value === 'string') {
                    field.value = value;
                }
            });
        } catch {
            sessionStorage.removeItem(draftKey);
        }
    }

    resilientForm.addEventListener('input', saveDraft);
    resilientForm.addEventListener('change', saveDraft);
    window.addEventListener('offline', () => showStatus(copy.offline, true));
    window.addEventListener('online', () => showStatus(copy.online, true));

    function showFieldErrors(errors) {
        resilientForm.querySelectorAll('small.error[data-async-error]').forEach((node) => node.remove());
        Object.entries(errors).forEach(([name, message]) => {
            const field = resilientForm.elements.namedItem(name);
            if (!field || typeof message !== 'string') {
                return;
            }
            const error = document.createElement('small');
            error.className = 'error';
            error.dataset.asyncError = 'true';
            error.textContent = message;
            field.insertAdjacentElement('afterend', error);
        });
    }

    async function submitStudentForm() {
        saveDraft();
        if (!navigator.onLine) {
            showStatus(copy.offline, true);
            return;
        }

        submitButton.disabled = true;
        retryButton.hidden = true;
        showStatus(copy.sending);
        try {
            const response = await fetch(resilientForm.action, {
                method: 'POST',
                body: new FormData(resilientForm),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const result = await response.json();
            if (response.status === 422) {
                const errors = result.errors || {};
                showFieldErrors(errors);
                showStatus(errors.form || copy.correct, false, 'error');
                return;
            }
            if (response.status === 409) {
                showStatus(result.message || copy.retry, true, 'error');
                return;
            }
            if (!response.ok || !result.ok) {
                showStatus(copy.server, true, 'error');
                return;
            }
            sessionStorage.removeItem(draftKey);
            window.location.assign(result.redirect);
        } catch {
            showStatus(copy.retry, true, 'error');
        } finally {
            submitButton.disabled = false;
        }
    }

    resilientForm.addEventListener('submit', (event) => {
        event.preventDefault();
        submitStudentForm();
    });
    retryButton.addEventListener('click', submitStudentForm);

    if (!navigator.onLine) {
        showStatus(copy.offline, true);
    }
}
</script>
