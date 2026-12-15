<?php
declare(strict_types=1);

class CommandeControllerV2
{
    private const STATUTS = ['en_attente', 'payee', 'expediee', 'annulee'];

    public static function lister(): void
    {
        $query = Flight::request()->query;
        $page = self::entierQuery($query->page, 1);
        $limite = self::entierQuery($query->limite, 10);
        $statut = $query->statut !== null ? (string) $query->statut : null;
        $erreurs = [];

        if ($page === null || $page < 1) {
            $erreurs['page'] = 'entier supérieur ou égal à 1 attendu';
        }
        if ($limite === null || $limite < 1 || $limite > 100) {
            $erreurs['limite'] = 'entier entre 1 et 100 attendu';
        }
        if ($statut !== null && !in_array($statut, self::STATUTS, true)) {
            $erreurs['statut'] = 'statut invalide';
        }
        if ($erreurs) {
            Reponse::erreurV2('VALIDATION', 'Paramètres invalides', $erreurs, 400);
            return;
        }

        $total = CommandeModel::compter($statut);
        $commandes = CommandeModel::lister($statut, $limite, ($page - 1) * $limite);
        $liste = array_map([CommandePresenterV2::class, 'presenter'], $commandes);

        Reponse::ok([
            'data' => $liste,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ]);
    }

    public static function lire(int $id): void
    {
        $commande = CommandeModel::trouver($id);
        if ($commande === null) {
            self::introuvable();
            return;
        }

        Reponse::ok(CommandePresenterV2::presenter($commande));
    }

    public static function creer(): void
    {
        $commande = self::lireEtValiderCorps();
        if ($commande === null) {
            return;
        }

        $id = CommandeModel::creer($commande);
        Flight::response()->header('Location', "/api/v2/commandes/$id");
        Reponse::ok(CommandePresenterV2::presenter(CommandeModel::trouver($id)), 201);
    }

    public static function modifier(int $id): void
    {
        if (CommandeModel::trouver($id) === null) {
            self::introuvable();
            return;
        }

        $commande = self::lireEtValiderCorps();
        if ($commande === null) {
            return;
        }

        CommandeModel::modifier($id, $commande);
        $updated = CommandeModel::trouver($id);
        if ($updated === null) {
            self::introuvable();
            return;
        }

        Reponse::ok(CommandePresenterV2::presenter($updated));
    }

    public static function supprimer(int $id): void
    {
        if (CommandeModel::trouver($id) === null || !CommandeModel::supprimer($id)) {
            self::introuvable();
            return;
        }

        Reponse::sansContenu();
    }

    private static function lireEtValiderCorps(): ?array
    {
        $json = json_decode(Flight::request()->getBody());
        if (!is_object($json)) {
            Reponse::erreurV2('INVALID_JSON', 'Corps JSON invalide', [], 400);
            return null;
        }
        $data = (array) $json;

        $montant = $data['montant'] ?? null;
        $donneesModele = [
            'client' => $data['client'] ?? null,
            'montant' => is_array($montant) ? ($montant['valeur'] ?? null) : null,
            'statut' => $data['statut'] ?? null,
            'date_cmd' => $data['date_commande'] ?? null,
        ];
        $erreurs = CommandeModel::valider($donneesModele);
        if (!is_array($montant) || ($montant['devise'] ?? null) !== 'MGA') {
            $erreurs['montant'] = 'objet avec valeur entière et devise MGA attendu';
        }

        if ($erreurs) {
            $champs = [];
            foreach ($erreurs as $champ => $message) {
                $champs[$champ === 'date_cmd' ? 'date_commande' : $champ] = $message;
            }
            Reponse::erreurV2('VALIDATION', 'Données invalides', $champs, 400);
            return null;
        }

        return [
            'client' => trim($donneesModele['client']),
            'montant' => (int) $donneesModele['montant'],
            'statut' => $donneesModele['statut'],
            'date_cmd' => $donneesModele['date_cmd'],
        ];
    }

    private static function entierQuery($value, int $default): ?int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer === false ? null : $integer;
    }

    private static function introuvable(): void
    {
        Reponse::erreurV2('NOT_FOUND', 'Commande introuvable', [], 404);
    }
}
