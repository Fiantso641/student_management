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

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$dbDir = dirname($config['db_path']);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0775, true);
}

Flight::register('db', PDO::class, ['sqlite:' . $config['db_path']], function (PDO $pdo): void {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});

function init_db(): void
{
    Flight::db()->exec(
        "CREATE TABLE IF NOT EXISTS commandes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client TEXT NOT NULL,
            montant INTEGER NOT NULL,
            statut TEXT NOT NULL DEFAULT 'en_attente',
            date_cmd TEXT NOT NULL
        )"
    );
}
init_db();

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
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

function view(string $name, array $data = []): void
{
    Flight::render($name, $data, 'content');
    Flight::render('layout', [
        'title' => $data['title'] ?? Flight::get('config')['app_name'],
    ]);
}
