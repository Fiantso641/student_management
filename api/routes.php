<?php
declare(strict_types=1);

require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/Reponse.php';

Flight::group('/api/v1', function (): void {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('GET /commandes/@id:[0-9]+', function (string $id): void {
        CommandeControllerV1::lire((int) $id);
    });
    Flight::route('PUT /commandes/@id:[0-9]+', function (string $id): void {
        CommandeControllerV1::modifier((int) $id);
    });
    Flight::route('DELETE /commandes/@id:[0-9]+', function (string $id): void {
        CommandeControllerV1::supprimer((int) $id);
    });
});

Flight::map('notFound', function (): void {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    Flight::response()
        ->clearBody()
        ->status(404)
        ->write('<h1>404 Not Found</h1><h3>The page you have requested could not be found.</h3>')
        ->send();
});

Flight::map('methodNotFound', function ($route): void {
    Flight::response()->header('Allow', implode(', ', $route->methods));
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Méthode non autorisée', 405);
        return;
    }

    Flight::halt(405, 'Method Not Allowed. Allowed Methods are: ' . implode(', ', $route->methods));
});
