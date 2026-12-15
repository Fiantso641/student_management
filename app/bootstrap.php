<?php
declare(strict_types=1);

if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
    http_response_code(500);
    exit('Dépendances manquantes : exécutez "composer install" à la racine du projet.');
}
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../models/CommandeModel.php';

$config = require __DIR__ . '/../config.php';
Flight::set('config', $config);
Flight::set('flight.views.path', __DIR__ . '/views');

// ---------- Session ----------
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// ---------- Base de données SQLite ----------
$dbDir = dirname($config['db_path']);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0775, true);
}

Flight::register('db', PDO::class, ['sqlite:' . $config['db_path']], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});

function init_db(): void
{
    $db = Flight::db();
    $config = Flight::get('config');

    $db->exec('
        CREATE TABLE IF NOT EXISTS users (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            username      TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role          TEXT NOT NULL DEFAULT \'admin\',
            created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ');

    $userColumns = $db->query('PRAGMA table_info(users)')->fetchAll();
    $hasRole = false;
    foreach ($userColumns as $column) {
        if ($column['name'] === 'role') {
            $hasRole = true;
            break;
        }
    }
    if (!$hasRole) {
        $db->exec("ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'admin'");
    }

    $db->exec('
        CREATE TABLE IF NOT EXISTS user_preferences (
            user_id INTEGER PRIMARY KEY,
            language TEXT NOT NULL DEFAULT \'fr\' CHECK (language IN (\'fr\', \'en\')),
            notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS students (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            matricule  TEXT NOT NULL UNIQUE,
            nom        TEXT NOT NULL,
            prenom     TEXT NOT NULL,
            email      TEXT NOT NULL,
            date_naissance TEXT,
            filiere    TEXT NOT NULL,
            niveau     TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            deleted_at TEXT DEFAULT NULL
        )
    ');

    $studentColumns = $db->query('PRAGMA table_info(students)')->fetchAll();
    $studentColumnNames = [];
    foreach ($studentColumns as $column) {
        $studentColumnNames[] = $column['name'];
    }
    if (!in_array('date_naissance', $studentColumnNames, true)) {
        $db->exec('ALTER TABLE students ADD COLUMN date_naissance TEXT');
    }
    if (!in_array('updated_at', $studentColumnNames, true)) {
        $db->exec('ALTER TABLE students ADD COLUMN updated_at TEXT');
        $db->exec('UPDATE students SET updated_at = created_at WHERE updated_at IS NULL');
    }
    if (!in_array('deleted_at', $studentColumnNames, true)) {
        $db->exec('ALTER TABLE students ADD COLUMN deleted_at TEXT DEFAULT NULL');
    }
    $db->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_students_email_unique ON students(email)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_students_deleted_at ON students(deleted_at)');

    $db->exec('
        CREATE TABLE IF NOT EXISTS audit_logs (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_id        INTEGER,
            actor_username  TEXT NOT NULL,
            action          TEXT NOT NULL,
            entity          TEXT,
            entity_id       INTEGER,
            details         TEXT NOT NULL DEFAULT \'\',
            created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_audit_logs_created_at ON audit_logs(created_at)');
    $db->exec('
        CREATE TABLE IF NOT EXISTS student_submissions (
            submission_key TEXT PRIMARY KEY,
            payload_hash TEXT NOT NULL,
            student_id INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ');
    $db->exec('
        CREATE TABLE IF NOT EXISTS commandes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client TEXT NOT NULL,
            montant INTEGER NOT NULL,
            statut TEXT NOT NULL DEFAULT \'en_attente\',
            date_cmd TEXT NOT NULL
        )
    ');

    // Création du compte admin au premier lancement
    $ensureUser = function (string $username, string $password, string $role) use ($db): void {
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if (!$stmt->fetch()) {
            $insert = $db->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
            $insert->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]);
        }
    };

    $ensureUser($config['admin_username'], $config['admin_password'], 'admin');
    $ensureUser($config['manager_username'], $config['manager_password'], 'gestionnaire');
    $ensureUser($config['reader_username'], $config['reader_password'], 'lecteur');
    $db->exec(
        'INSERT OR IGNORE INTO user_preferences (user_id)
         SELECT id FROM users'
    );

    $adminStmt = $db->prepare("UPDATE users SET role = 'admin' WHERE username = ?");
    $adminStmt->execute([$config['admin_username']]);

    $users = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($users > 0) {
        $studentCount = (int) $db->query('SELECT COUNT(*) FROM students')->fetchColumn();
        // Données de démonstration (uniquement si la base ne contient aucun étudiant)
        if ($studentCount === 0 && !empty($config['seed_demo'])) {
            $demo = [
                ['ETU000001', 'Rakoto',     'Andry',  'andry.rakoto@example.com',     '2002-03-14', 'Informatique', 'L3'],
                ['ETU000002', 'Rasoa',      'Mialy',  'mialy.rasoa@example.com',      '2003-08-22', 'Informatique', 'L2'],
                ['ETU000003', 'Randria',    'Hery',   'hery.randria@example.com',     '2001-11-05', 'Gestion',      'M1'],
                ['ETU000004', 'Razafy',     'Tiana',  'tiana.razafy@example.com',     '2004-01-19', 'Droit',        'L1'],
                ['ETU000005', 'Andrianina', 'Lova',   'lova.andrianina@example.com',  '2002-06-30', 'Gestion',      'L3'],
            ];
            $ins = $db->prepare(
                'INSERT OR IGNORE INTO students (matricule, nom, prenom, email, date_naissance, filiere, niveau)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($demo as $row) {
                $ins->execute($row);
            }
        }
    }
}
init_db();

// ---------- Utilitaires ----------
const NIVEAUX = ['L1', 'L2', 'L3', 'M1', 'M2'];

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_logged(): bool
{
    return isset($_SESSION['user_id']);
}

function require_auth(): void
{
    if (!is_logged()) {
        flash('error', 'Veuillez vous connecter.');
        Flight::redirect('/login');
        exit;
    }
}

function user_role(): string
{
    return (string) ($_SESSION['role'] ?? 'lecteur');
}

function can_manage_students(): bool
{
    return in_array(user_role(), ['admin', 'gestionnaire'], true);
}

function can_delete_students(): bool
{
    return user_role() === 'admin';
}

function current_language(): string
{
    return in_array($_SESSION['language'] ?? 'fr', ['fr', 'en'], true)
        ? (string) ($_SESSION['language'] ?? 'fr')
        : 'fr';
}

function notifications_enabled(): bool
{
    return (bool) ($_SESSION['notifications_enabled'] ?? true);
}

function t(string $text): string
{
    static $english = [
        'Connexion' => 'Sign in',
        'Accédez à votre espace de gestion' => 'Access your management workspace',
        'Mot de passe' => 'Password',
        'Se connecter' => 'Sign in',
        'Tableau de bord' => 'Dashboard',
        'Étudiants' => 'Students',
        'Liste des étudiants' => 'Student list',
        'Ajouter un étudiant' => 'Add a student',
        'Modifier un étudiant' => 'Edit student',
        'Ajouter' => 'Add',
        'Corbeille' => 'Trash',
        'Étudiant supprimé' => 'Deleted student',
        'Supprimé le' => 'Deleted at',
        'La corbeille est vide.' => 'The trash is empty.',
        'Toutes les actions' => 'All actions',
        'Date' => 'Date',
        'Élément' => 'Item',
        'Filtrer par filière' => 'Filter by program',
        'Filtrer par niveau' => 'Filter by level',
        'Enregistrement' => 'Save',
        'Journal des actions' => 'Activity log',
        'Mon profil' => 'My profile',
        'Préférences' => 'Preferences',
        'Langue de l’interface' => 'Interface language',
        'Activer les notifications' => 'Enable notifications',
        'Afficher les alertes pertinentes sur le tableau de bord.' => 'Show relevant alerts on the dashboard.',
        'Réessayer' => 'Retry',
        'Annuler' => 'Cancel',
        'Confirmer' => 'Confirm',
        'Déconnexion' => 'Sign out',
        'Étudiant' => 'Student',
        'Filières' => 'Programs',
        'Par filière' => 'By program',
        'Par niveau' => 'By level',
        'Derniers étudiants ajoutés' => 'Recently added students',
        'Aucune donnée.' => 'No data yet.',
        'Aucun étudiant pour le moment.' => 'No students yet.',
        'Aucun étudiant trouvé.' => 'No students found.',
        'Rechercher' => 'Search',
        'Réinitialiser' => 'Reset',
        'Rechercher (nom, matricule, email, filière)…' => 'Search (name, student ID, email, program)…',
        'Toutes les filières' => 'All programs',
        'Tous les niveaux' => 'All levels',
        'Trier par' => 'Sort by',
        'Sens du tri' => 'Sort direction',
        'Croissant' => 'Ascending',
        'Décroissant' => 'Descending',
        'Matricule' => 'Student ID',
        'Nom' => 'Last name',
        'Prénom' => 'First name',
        'Email' => 'Email',
        'Date de naissance' => 'Date of birth',
        'Filière' => 'Program',
        'Niveau' => 'Level',
        'Actions' => 'Actions',
        'Enregistrer' => 'Save',
        'Annuler' => 'Cancel',
        'Modifier' => 'Edit',
        'Supprimer' => 'Delete',
        'Restaurer' => 'Restore',
        'Supprimer définitivement' => 'Delete permanently',
        '← Retour à la liste' => '← Back to list',
        '← Tableau de bord' => '← Dashboard',
        'Utilisateur' => 'User',
        'Filtrer par action' => 'Filter by action',
        'Filtrer' => 'Filter',
        'Aucune action ne correspond à ces filtres.' => 'No actions match these filters.',
        'Étudiant ajouté avec succès.' => 'Student added successfully.',
        'Laissez ces champs vides si vous ne souhaitez pas le modifier.' => 'Leave these fields blank to keep your current password.',
        'Changer le mot de passe' => 'Change password',
        'Nom d’utilisateur' => 'Username',
        'Mot de passe actuel' => 'Current password',
        'Nouveau mot de passe (8 caractères minimum)' => 'New password (at least 8 characters)',
        'Confirmer le nouveau mot de passe' => 'Confirm new password',
    ];

    if (current_language() !== 'en') {
        return $text;
    }

    if (preg_match('/^Bienvenue, (.+) !$/u', $text, $matches)) {
        return 'Welcome, ' . $matches[1] . '!';
    }

    return $english[$text] ?? $text;
}

function require_admin(): void
{
    if (!can_delete_students()) {
        Flight::halt(403, 'Cette page est réservée à l’administrateur.');
    }
}

function require_permission(string $permission): void
{
    $allowed = $permission === 'manage'
        ? can_manage_students()
        : ($permission === 'delete' && can_delete_students());

    if (!$allowed) {
        Flight::halt(403, 'Vous n’avez pas les autorisations nécessaires.');
    }
}

function audit_log(
    string $action,
    ?string $entity = null,
    ?int $entityId = null,
    string $details = '',
    ?string $actorUsername = null
): void {
    $stmt = Flight::db()->prepare(
        'INSERT INTO audit_logs (actor_id, actor_username, action, entity, entity_id, details)
         VALUES (:actor_id, :actor_username, :action, :entity, :entity_id, :details)'
    );
    $stmt->execute([
        'actor_id' => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        'actor_username' => $actorUsername ?? (string) ($_SESSION['username'] ?? 'anonyme'),
        'action' => $action,
        'entity' => $entity,
        'entity_id' => $entityId,
        'details' => $details,
    ]);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $token = (string) Flight::request()->data->csrf;
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
        Flight::halt(403, 'Jeton CSRF invalide. Rechargez la page.');
    }
}

// Rend une vue dans le layout commun
function view(string $name, array $data = []): void
{
    Flight::render($name, $data, 'content');
    Flight::render('layout', [
        'title' => $data['title'] ?? Flight::get('config')['app_name'],
    ]);
}
