<?php
declare(strict_types=1);

const MAX_TENTATIVES = 5;   // tentatives de connexion avant blocage
const BLOCAGE_SECONDES = 60;

// ---------- Accueil ----------
Flight::route('GET /', function () {
    Flight::redirect(is_logged() ? '/dashboard' : '/login');
});

// ---------- Authentification ----------
Flight::route('GET /login', function () {
    if (is_logged()) {
        Flight::redirect('/dashboard');
        return;
    }
    view('login', ['title' => 'Connexion']);
});

Flight::route('POST /login', function () {
    csrf_check();
    $req = Flight::request();
    $username = trim((string) $req->data->username);
    $password = (string) $req->data->password;

    // Limitation simple des tentatives (par session)
    $blockedUntil = (int) ($_SESSION['login_blocked_until'] ?? 0);
    if ($blockedUntil > time()) {
        audit_log('login_blocked', actorUsername: $username !== '' ? $username : 'anonyme');
        view('login', [
            'title'    => 'Connexion',
            'error'    => 'Trop de tentatives. Réessayez dans ' . ($blockedUntil - time()) . ' s.',
            'username' => $username,
        ]);
        return;
    }

    $stmt = Flight::db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'] ?? 'lecteur';
        $preferences = Flight::db()->prepare(
            'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?'
        );
        $preferences->execute([(int) $user['id']]);
        $userPreferences = $preferences->fetch() ?: ['language' => 'fr', 'notifications_enabled' => 1];
        $_SESSION['language'] = $userPreferences['language'];
        $_SESSION['notifications_enabled'] = (bool) $userPreferences['notifications_enabled'];
        audit_log('login_success');
        flash('success', 'Bienvenue, ' . $user['username'] . ' !');
        Flight::redirect('/dashboard');
        return;
    }

    audit_log('login_failed', actorUsername: $username !== '' ? $username : 'anonyme');
    $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= MAX_TENTATIVES) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_blocked_until'] = time() + BLOCAGE_SECONDES;
    }

    view('login', [
        'title'    => 'Connexion',
        'error'    => 'Identifiants incorrects.',
        'username' => $username,
    ]);
});

Flight::route('POST /logout', function () {
    require_auth();
    csrf_check();
    audit_log('logout');
    $_SESSION = [];
    session_destroy();
    session_start();
    flash('success', 'Vous êtes déconnecté.');
    Flight::redirect('/login');
});

// ---------- Préférences ----------
Flight::route('GET /preferences', function () {
    require_auth();
    $stmt = Flight::db()->prepare(
        'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $preferences = $stmt->fetch() ?: ['language' => 'fr', 'notifications_enabled' => 1];

    view('preferences', [
        'title' => 'Préférences',
        'preferences' => $preferences,
        'errors' => [],
    ]);
});

Flight::route('POST /preferences', function () {
    require_auth();
    csrf_check();
    $request = Flight::request()->data;
    $language = (string) $request->language;
    $notificationsEnabled = (string) $request->notifications_enabled === '1' ? 1 : 0;
    $errors = [];

    if (!in_array($language, ['fr', 'en'], true)) {
        $errors['language'] = 'Choisissez une langue disponible.';
    }

    $preferences = [
        'language' => in_array($language, ['fr', 'en'], true) ? $language : 'fr',
        'notifications_enabled' => $notificationsEnabled,
    ];

    if (!$errors) {
        $stmt = Flight::db()->prepare(
            'INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at)
             VALUES (:user_id, :language, :notifications_enabled, CURRENT_TIMESTAMP)
             ON CONFLICT(user_id) DO UPDATE SET
                 language = excluded.language,
                 notifications_enabled = excluded.notifications_enabled,
                 updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            'user_id' => (int) $_SESSION['user_id'],
            'language' => $language,
            'notifications_enabled' => $notificationsEnabled,
        ]);
        $_SESSION['language'] = $language;
        $_SESSION['notifications_enabled'] = (bool) $notificationsEnabled;
        audit_log('preferences_updated');
        flash('success', $language === 'en' ? 'Preferences saved.' : 'Préférences enregistrées.');
        Flight::redirect('/preferences');
        return;
    }

    view('preferences', [
        'title' => 'Préférences',
        'preferences' => $preferences,
        'errors' => $errors,
    ]);
});

// ---------- Profil ----------
Flight::route('GET /profile', function () {
    require_auth();
    $stmt = Flight::db()->prepare('SELECT username FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        Flight::halt(404, 'Utilisateur introuvable.');
    }

    view('profile', [
        'title' => 'Mon profil',
        'username' => $user['username'],
        'errors' => [],
    ]);
});

Flight::route('POST /profile', function () {
    require_auth();
    csrf_check();

    $request = Flight::request()->data;
    $username = trim((string) $request->username);
    $currentPassword = (string) $request->current_password;
    $newPassword = (string) $request->new_password;
    $confirmPassword = (string) $request->confirm_password;
    $errors = [];

    if ($username === '' || strlen($username) > 80) {
        $errors['username'] = 'Le nom d’utilisateur est obligatoire (80 caractères maximum).';
    }

    $stmt = Flight::db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        Flight::halt(404, 'Utilisateur introuvable.');
    }

    if ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '') {
        if (!password_verify($currentPassword, $user['password_hash'])) {
            $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }
    }

    if (!$errors) {
        try {
            if ($newPassword !== '') {
                $stmt = Flight::db()->prepare(
                    'UPDATE users SET username = ?, password_hash = ? WHERE id = ?'
                );
                $stmt->execute([
                    $username,
                    password_hash($newPassword, PASSWORD_DEFAULT),
                    (int) $_SESSION['user_id'],
                ]);
            } else {
                $stmt = Flight::db()->prepare('UPDATE users SET username = ? WHERE id = ?');
                $stmt->execute([$username, (int) $_SESSION['user_id']]);
            }
            $_SESSION['username'] = $username;
            audit_log('profile_updated');
            flash('success', 'Votre profil a été mis à jour.');
            Flight::redirect('/profile');
            return;
        } catch (PDOException $ex) {
            if (str_starts_with((string) $ex->getCode(), '23')) {
                $errors['username'] = 'Ce nom d’utilisateur est déjà utilisé.';
            } else {
                throw $ex;
            }
        }
    }

    view('profile', [
        'title' => 'Mon profil',
        'username' => $username,
        'errors' => $errors,
    ]);
});

// ---------- Tableau de bord ----------
Flight::route('GET /dashboard', function () {
    require_auth();
    $db = Flight::db();

    $total      = (int) $db->query('SELECT COUNT(*) FROM students WHERE deleted_at IS NULL')->fetchColumn();
    $nbFilieres = (int) $db->query('SELECT COUNT(DISTINCT filiere) FROM students WHERE deleted_at IS NULL')->fetchColumn();
    $parFiliere = $db->query('SELECT filiere, COUNT(*) AS nb FROM students WHERE deleted_at IS NULL GROUP BY filiere ORDER BY nb DESC')->fetchAll();
    $parNiveau  = $db->query('SELECT niveau, COUNT(*) AS nb FROM students WHERE deleted_at IS NULL GROUP BY niveau ORDER BY niveau')->fetchAll();
    $recents    = $db->query('SELECT * FROM students WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 5')->fetchAll();
    $trashCount = (int) $db->query('SELECT COUNT(*) FROM students WHERE deleted_at IS NOT NULL')->fetchColumn();

    view('dashboard', [
        'title'      => 'Tableau de bord',
        'total'      => $total,
        'nbFilieres' => $nbFilieres,
        'parFiliere' => $parFiliere,
        'parNiveau'  => $parNiveau,
        'recents'    => $recents,
        'trashCount' => $trashCount,
    ]);
});

// ---------- Commandes ----------
Flight::route('GET /commandes', function () {
    require_auth();
    $db = Flight::db();
    $commandes = $db->query('SELECT * FROM commandes ORDER BY date_cmd DESC, id DESC')->fetchAll();
    $stats = $db->query(
        "SELECT COUNT(*) AS total, SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
                COALESCE(SUM(montant), 0) AS montant_total FROM commandes"
    )->fetch();

    view('commandes', [
        'title' => 'Commandes',
        'commandes' => $commandes,
        'stats' => $stats,
        'commande' => ['date_cmd' => date('Y-m-d'), 'statut' => 'en_attente'],
        'errors' => [],
    ]);
});

Flight::route('POST /commandes', function () {
    require_auth();
    require_permission('manage');
    csrf_check();

    $request = Flight::request()->data;
    $commande = [
        'client' => trim((string) $request->client),
        'montant' => trim((string) $request->montant),
        'statut' => (string) $request->statut,
        'date_cmd' => (string) $request->date_cmd,
    ];
    $errors = [];

    if ($commande['client'] === '' || mb_strlen($commande['client']) > 120) {
        $errors['client'] = 'Saisissez un nom de client (120 caractères maximum).';
    }
    if (!preg_match('/\A\d+\z/', $commande['montant']) || filter_var($commande['montant'], FILTER_VALIDATE_INT) === false) {
        $errors['montant'] = 'Le montant doit être un nombre entier positif en Ariary.';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $commande['date_cmd']);
    if (!$date || $date->format('Y-m-d') !== $commande['date_cmd']) {
        $errors['date_cmd'] = 'Saisissez une date valide.';
    }
    $statuts = ['en_attente', 'payee', 'expediee', 'annulee'];
    if (!in_array($commande['statut'], $statuts, true)) {
        $errors['statut'] = 'Choisissez un statut valide.';
    }

    if (!$errors) {
        $stmt = Flight::db()->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd) VALUES (:client, :montant, :statut, :date_cmd)'
        );
        $stmt->execute([
            'client' => $commande['client'],
            'montant' => (int) $commande['montant'],
            'statut' => $commande['statut'],
            'date_cmd' => $commande['date_cmd'],
        ]);
        flash('success', 'Commande ajoutée avec succès.');
        Flight::redirect('/commandes');
        return;
    }

    $db = Flight::db();
    $commandes = $db->query('SELECT * FROM commandes ORDER BY date_cmd DESC, id DESC')->fetchAll();
    $stats = $db->query(
        "SELECT COUNT(*) AS total, SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
                COALESCE(SUM(montant), 0) AS montant_total FROM commandes"
    )->fetch();
    view('commandes', [
        'title' => 'Commandes',
        'commandes' => $commandes,
        'stats' => $stats,
        'commande' => $commande,
        'errors' => $errors,
    ]);
});

// ---------- Corbeille ----------
Flight::route('GET /students/trash', function () {
    require_auth();
    require_permission('manage');
    $students = Flight::db()->query(
        'SELECT * FROM students WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC'
    )->fetchAll();

    view('students/trash', [
        'title' => 'Corbeille',
        'students' => $students,
    ]);
});

Flight::route('POST /students/@id:[0-9]+/restore', function ($id) {
    require_auth();
    require_permission('manage');
    csrf_check();
    find_deleted_student((int) $id);

    $stmt = Flight::db()->prepare(
        'UPDATE students SET deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    $stmt->execute([(int) $id]);
    audit_log('student_restored', 'student', (int) $id);
    flash('success', 'Étudiant restauré.');
    Flight::redirect('/students/trash');
});

Flight::route('POST /students/@id:[0-9]+/purge', function ($id) {
    require_auth();
    require_permission('delete');
    csrf_check();
    find_deleted_student((int) $id);

    $stmt = Flight::db()->prepare('DELETE FROM students WHERE id = ?');
    $stmt->execute([(int) $id]);
    audit_log('student_permanently_deleted', 'student', (int) $id);
    flash('success', 'Étudiant supprimé définitivement.');
    Flight::redirect('/students/trash');
});

// ---------- Liste des étudiants (recherche, filtres, tri et pagination) ----------
Flight::route('GET /students', function () {
    require_auth();
    $query = Flight::request()->query;
    $q = trim((string) $query->q);
    $filiere = trim((string) $query->filiere);
    $niveau = (string) $query->niveau;
    $sort = (string) $query->sort;
    $direction = strtoupper((string) $query->direction) === 'DESC' ? 'DESC' : 'ASC';
    $page = max(1, (int) $query->page);
    $perPage = 10;

    $sortColumns = [
        'matricule' => 'matricule',
        'nom' => 'nom',
        'prenom' => 'prenom',
        'filiere' => 'filiere',
        'niveau' => 'niveau',
    ];
    $sortColumn = $sortColumns[$sort] ?? 'nom';
    $conditions = ['deleted_at IS NULL'];
    $parameters = [];
    if ($q !== '') {
        $conditions[] = '(nom LIKE :q OR prenom LIKE :q OR matricule LIKE :q OR email LIKE :q OR date_naissance LIKE :q OR filiere LIKE :q)';
        $parameters['q'] = '%' . $q . '%';
    }
    if ($filiere !== '') {
        $conditions[] = 'filiere = :filiere';
        $parameters['filiere'] = $filiere;
    }
    if (in_array($niveau, NIVEAUX, true)) {
        $conditions[] = 'niveau = :niveau';
        $parameters['niveau'] = $niveau;
    } else {
        $niveau = '';
    }

    $where = implode(' AND ', $conditions);
    $db = Flight::db();
    $countStmt = $db->prepare("SELECT COUNT(*) FROM students WHERE $where");
    $countStmt->execute($parameters);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare(
        "SELECT * FROM students WHERE $where ORDER BY $sortColumn $direction, id ASC LIMIT :limit OFFSET :offset"
    );
    foreach ($parameters as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    view('students/list', [
        'title'    => 'Étudiants',
        'students' => $stmt->fetchAll(),
        'q'        => $q,
        'filiere' => $filiere,
        'niveau' => $niveau,
        'sort' => $sortColumn,
        'direction' => $direction,
        'page' => $page,
        'total' => $total,
        'totalPages' => $totalPages,
        'filieres' => $db->query('SELECT DISTINCT filiere FROM students WHERE deleted_at IS NULL ORDER BY filiere')->fetchAll(PDO::FETCH_COLUMN),
    ]);
});

// ---------- Formulaire : création ----------
Flight::route('GET /students/create', function () {
    require_auth();
    require_permission('manage');
    view('students/form', [
        'title'   => 'Ajouter un étudiant',
        'student' => [],
        'errors'  => [],
        'action'  => '/students',
        'submissionKey' => bin2hex(random_bytes(32)),
    ]);
});

Flight::route('POST /students', function () {
    require_auth();
    require_permission('manage');
    csrf_check();

    [$data, $errors] = validate_student();
    $submissionKey = trim((string) Flight::request()->data->submission_key);
    if (!preg_match('/\A[a-f0-9]{64}\z/', $submissionKey)) {
        $errors['form'] = 'Jeton de formulaire invalide. Rechargez la page avant de réessayer.';
    }

    if (!$errors) {
        $db = Flight::db();
        $payloadHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        try {
            $db->beginTransaction();
            $existingStmt = $db->prepare(
                'SELECT payload_hash FROM student_submissions WHERE submission_key = ?'
            );
            $existingStmt->execute([$submissionKey]);
            $existingHash = $existingStmt->fetchColumn();
            if ($existingHash !== false) {
                if (!hash_equals((string) $existingHash, $payloadHash)) {
                    $db->rollBack();
                    if (is_ajax_request()) {
                        Flight::json(['ok' => false, 'message' => 'Ce formulaire a déjà été envoyé avec d’autres données. Rechargez la page.'], 409);
                        return;
                    }
                    view('students/form', [
                        'title' => 'Ajouter un étudiant',
                        'student' => $data,
                        'errors' => ['form' => 'Ce formulaire a déjà été envoyé avec d’autres données. Rechargez la page.'],
                        'action' => '/students',
                        'submissionKey' => $submissionKey,
                    ]);
                    return;
                } else {
                    $db->commit();
                    flash('success', 'Étudiant ajouté avec succès.');
                    if (is_ajax_request()) {
                        Flight::json(['ok' => true, 'redirect' => '/students']);
                        return;
                    }
                    Flight::redirect('/students');
                    return;
                }
            }

            $stmt = $db->prepare(
                'INSERT INTO students (matricule, nom, prenom, email, date_naissance, filiere, niveau)
                 VALUES (:matricule, :nom, :prenom, :email, :date_naissance, :filiere, :niveau)'
            );
            $stmt->execute($data);
            $studentId = (int) $db->lastInsertId();
            $keyStmt = $db->prepare(
                'INSERT INTO student_submissions (submission_key, payload_hash, student_id) VALUES (?, ?, ?)'
            );
            $keyStmt->execute([$submissionKey, $payloadHash, $studentId]);
            audit_log('student_created', 'student', $studentId);
            $db->commit();
            flash('success', 'Étudiant ajouté avec succès.');
            if (is_ajax_request()) {
                Flight::json(['ok' => true, 'redirect' => '/students']);
                return;
            }
            Flight::redirect('/students');
            return;
        } catch (PDOException $ex) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($ex->getCode() === '23000' && str_contains($ex->getMessage(), 'students.email')) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            } elseif ($ex->getCode() === '23000') {
                $errors['matricule'] = 'Ce matricule existe déjà.';
            } else {
                throw $ex;
            }
        }
    }

    if (is_ajax_request()) {
        Flight::json(['ok' => false, 'errors' => $errors], 422);
        return;
    }

    view('students/form', [
        'title'   => 'Ajouter un étudiant',
        'student' => $data,
        'errors'  => $errors,
        'action'  => '/students',
        'submissionKey' => preg_match('/\A[a-f0-9]{64}\z/', $submissionKey)
            ? $submissionKey
            : bin2hex(random_bytes(32)),
    ]);
});

// ---------- Formulaire : modification ----------
Flight::route('GET /students/@id:[0-9]+/edit', function ($id) {
    require_auth();
    require_permission('manage');
    $student = find_student((int) $id);

    view('students/form', [
        'title'   => 'Modifier un étudiant',
        'student' => $student,
        'errors'  => [],
        'action'  => "/students/$id/edit",
    ]);
});

Flight::route('POST /students/@id:[0-9]+/edit', function ($id) {
    require_auth();
    require_permission('manage');
    csrf_check();
    find_student((int) $id);

    [$data, $errors] = validate_student();

    if (!$errors) {
        try {
            $data['id'] = (int) $id;
            $stmt = Flight::db()->prepare(
                'UPDATE students
                 SET matricule = :matricule, nom = :nom, prenom = :prenom,
                     email = :email, date_naissance = :date_naissance, filiere = :filiere,
                     niveau = :niveau, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $stmt->execute($data);
            audit_log('student_updated', 'student', (int) $id);
            flash('success', 'Étudiant modifié avec succès.');
            Flight::redirect('/students');
            return;
        } catch (PDOException $ex) {
            unset($data['id']);
            if ($ex->getCode() === '23000' && str_contains($ex->getMessage(), 'students.email')) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            } elseif ($ex->getCode() === '23000') {
                $errors['matricule'] = 'Ce matricule existe déjà.';
            } else {
                throw $ex;
            }
        }
    }

    view('students/form', [
        'title'   => 'Modifier un étudiant',
        'student' => $data,
        'errors'  => $errors,
        'action'  => "/students/$id/edit",
    ]);
});

// ---------- Suppression (POST + CSRF) ----------
Flight::route('POST /students/@id:[0-9]+/delete', function ($id) {
    require_auth();
    require_permission('delete');
    csrf_check();
    find_student((int) $id);

    $stmt = Flight::db()->prepare(
        'UPDATE students SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    $stmt->execute([(int) $id]);
    audit_log('student_deleted', 'student', (int) $id);

    flash('success', 'Étudiant déplacé vers la corbeille.');
    Flight::redirect('/students');
});

// ---------- Journal d'audit réservé à l'administrateur ----------
Flight::route('GET /admin/journal', function () {
    require_auth();
    require_admin();

    $query = Flight::request()->query;
    $action = trim((string) $query->action);
    $actor = trim((string) $query->actor);
    $from = trim((string) $query->from);
    $to = trim((string) $query->to);
    $page = max(1, (int) $query->page);
    $perPage = 20;
    $conditions = ['1 = 1'];
    $parameters = [];

    if ($action !== '') {
        $conditions[] = 'action = :action';
        $parameters['action'] = $action;
    }
    if ($actor !== '') {
        $conditions[] = 'actor_username LIKE :actor';
        $parameters['actor'] = '%' . $actor . '%';
    }
    foreach (['from' => $from, 'to' => $to] as $key => $date) {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if ($parsed && $parsed->format('Y-m-d') === $date) {
            $conditions[] = $key === 'from' ? 'date(created_at) >= :from' : 'date(created_at) <= :to';
            $parameters[$key] = $date;
        } else {
            ${$key} = '';
        }
    }

    $where = implode(' AND ', $conditions);
    $db = Flight::db();
    $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs WHERE $where");
    $countStmt->execute($parameters);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $stmt = $db->prepare(
        "SELECT * FROM audit_logs WHERE $where ORDER BY id DESC LIMIT :limit OFFSET :offset"
    );
    foreach ($parameters as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();

    view('admin/journal', [
        'title' => 'Journal des actions',
        'logs' => $stmt->fetchAll(),
        'actions' => $db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN),
        'action' => $action,
        'actor' => $actor,
        'from' => $from,
        'to' => $to,
        'page' => $page,
        'total' => $total,
        'totalPages' => $totalPages,
    ]);
});

// ---------- Fonctions utilitaires des routes ----------
function find_student(int $id): array
{
    $stmt = Flight::db()->prepare('SELECT * FROM students WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $student = $stmt->fetch();
    if (!$student) {
        Flight::halt(404, 'Étudiant introuvable.');
    }
    return $student;
}

function find_deleted_student(int $id): array
{
    $stmt = Flight::db()->prepare('SELECT * FROM students WHERE id = ? AND deleted_at IS NOT NULL');
    $stmt->execute([$id]);
    $student = $stmt->fetch();
    if (!$student) {
        Flight::halt(404, 'Étudiant supprimé introuvable.');
    }
    return $student;
}

function validate_student(): array
{
    $d = Flight::request()->data;
    $data = [
        'matricule' => strtoupper(trim((string) $d->matricule)),
        'nom'       => trim((string) $d->nom),
        'prenom'    => trim((string) $d->prenom),
        'email'     => trim((string) $d->email),
        'date_naissance' => trim((string) $d->date_naissance),
        'filiere'   => trim((string) $d->filiere),
        'niveau'    => trim((string) $d->niveau),
    ];

    $errors = [];
    if ($data['matricule'] === '') $errors['matricule'] = 'Le matricule est obligatoire.';
    if ($data['nom'] === '')       $errors['nom']       = 'Le nom est obligatoire.';
    if ($data['prenom'] === '')    $errors['prenom']    = 'Le prénom est obligatoire.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email invalide.';
    $birthDate = DateTime::createFromFormat('!Y-m-d', $data['date_naissance']);
    if (!$birthDate
        || $birthDate->format('Y-m-d') !== $data['date_naissance']
        || $birthDate > new DateTimeImmutable('today')) {
        $errors['date_naissance'] = 'La date de naissance est obligatoire, valide et ne peut pas être future.';
    }

    function is_ajax_request(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }
    if ($data['filiere'] === '')   $errors['filiere']   = 'La filière est obligatoire.';
    if (!in_array($data['niveau'], NIVEAUX, true)) $errors['niveau'] = 'Niveau invalide.';

    return [$data, $errors];
}
