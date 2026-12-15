<?php
declare(strict_types=1);

require_once __DIR__ . '/v1/CommandeControllerV1.php';

Flight::group('/api/v1', function (): void {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', function (string $id): void {
        CommandeControllerV1::lire((int) $id);
    });
});
