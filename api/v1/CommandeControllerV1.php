<?php
declare(strict_types=1);

class CommandeControllerV1
{
    public static function lister(): void
    {
        Flight::json(CommandeModel::lister());
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        Flight::json($commande);
    }
}
