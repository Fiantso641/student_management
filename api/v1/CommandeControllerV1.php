<?php
declare(strict_types=1);

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = array_map(
            [CommandePresenterV1::class, 'presenter'],
            CommandeModel::lister()
        );
        Reponse::ok($liste);
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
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
        Reponse::ok(CommandePresenterV1::presenter(CommandeModel::trouver($id)), 201);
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

        Reponse::ok(CommandePresenterV1::presenter($updated));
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
        $erreurs = CommandeModel::valider($data);
        if ($erreurs) {
            $message = implode('; ', array_map(
                static fn(string $champ, string $erreur): string => "$champ : $erreur",
                array_keys($erreurs),
                array_values($erreurs)
            ));
            Reponse::erreur($message, 400);
            return null;
        }

        return [
            'client' => trim($data['client']),
            'montant' => (int) $data['montant'],
            'statut' => $data['statut'],
            'date_cmd' => $data['date_cmd'],
        ];
    }
}
