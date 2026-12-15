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
    $errors = [];

    if ($commande['client'] === '' || mb_strlen($commande['client']) > 120) {
        $errors['client'] = 'Saisissez un nom de client (120 caractères maximum).';
    }
    if (!preg_match('/\\A\\d+\\z/', $commande['montant'])
        || filter_var($commande['montant'], FILTER_VALIDATE_INT) === false) {
        $errors['montant'] = 'Le montant doit être un nombre entier positif en Ariary.';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $commande['date_cmd']);
    if (!$date || $date->format('Y-m-d') !== $commande['date_cmd']) {
        $errors['date_cmd'] = 'Saisissez une date valide.';
    }
    if (!in_array($commande['statut'], ['en_attente', 'payee', 'expediee', 'annulee'], true)) {
        $errors['statut'] = 'Choisissez un statut valide.';
    }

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
