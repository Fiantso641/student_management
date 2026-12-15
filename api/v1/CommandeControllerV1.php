<?php
declare(strict_types=1);

class CommandeControllerV1
{
    public static function lister(): void
    {
        Reponse::ok(CommandeModel::lister());
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($commande);
    }

    public static function creer(): void
    {
        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }

        $commande = self::validerDonnees($data);
        if ($commande === null) {
            return;
        }

        $id = CommandeModel::creer($commande);
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandeModel::trouver($id), 201);
    }

    public static function modifier(int $id): void
    {
        if (CommandeModel::trouver($id) === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }

        $commande = self::validerDonnees($data);
        if ($commande === null) {
            return;
        }

        CommandeModel::modifier($id, $commande);
        $updated = CommandeModel::trouver($id);
        if ($updated === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok($updated);
    }

    public static function supprimer(int $id): void
    {
        if (CommandeModel::trouver($id) === null || !CommandeModel::supprimer($id)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::sansContenu();
    }

    private static function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data) || array_is_list($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    private static function validerDonnees(array $data): ?array
    {
        $client = isset($data['client']) && is_string($data['client'])
            ? trim($data['client'])
            : '';
        $montant = $data['montant'] ?? null;
        $statut = $data['statut'] ?? null;
        $dateCmd = $data['date_cmd'] ?? null;
        $statuts = ['en_attente', 'payee', 'expediee', 'annulee'];
        $date = is_string($dateCmd) ? DateTime::createFromFormat('!Y-m-d', $dateCmd) : false;

        if ($client === '' || mb_strlen($client) > 120
            || !is_int($montant) || $montant < 0
            || !is_string($statut) || !in_array($statut, $statuts, true)
            || !is_string($dateCmd) || !$date || $date->format('Y-m-d') !== $dateCmd) {
            Reponse::erreur('Données de commande invalides', 400);
            return null;
        }

        return [
            'client' => $client,
            'montant' => $montant,
            'statut' => $statut,
            'date_cmd' => $dateCmd,
        ];
    }
}
