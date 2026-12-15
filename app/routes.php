<?php
declare(strict_types=1);

Flight::route('GET /', function (): void {
    Flight::redirect('/commandes');
});

Flight::route('GET /commandes', function (): void {
    view('commandes', [
        'title' => 'Commandes',
        'commandes' => CommandeModel::lister(),
        'stats' => CommandeModel::statistiques(),
        'commande' => ['date_cmd' => date('Y-m-d'), 'statut' => 'en_attente'],
        'errors' => [],
    ]);
});

Flight::route('POST /commandes', function (): void {
    csrf_check();

    $request = Flight::request()->data;
    $commande = [
        'client' => trim((string) $request->client),
        'montant' => trim((string) $request->montant),
        'statut' => (string) $request->statut,
        'date_cmd' => (string) $request->date_cmd,
    ];
    $errors = CommandeModel::valider($commande);

    if (!$errors) {
        CommandeModel::creer([
            'client' => $commande['client'],
            'montant' => (int) $commande['montant'],
            'statut' => $commande['statut'],
            'date_cmd' => $commande['date_cmd'],
        ]);
        flash('success', 'Commande ajoutée avec succès.');
        Flight::redirect('/commandes');
        return;
    }

    view('commandes', [
        'title' => 'Commandes',
        'commandes' => CommandeModel::lister(),
        'stats' => CommandeModel::statistiques(),
        'commande' => $commande,
        'errors' => $errors,
    ]);
});
