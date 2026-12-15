<?php
declare(strict_types=1);

class CommandeModel
{
    public static function valider(array $data): array
    {
        $erreurs = [];
        $client = $data['client'] ?? null;
        if (!is_string($client) || trim($client) === '') {
            $erreurs['client'] = 'obligatoire';
        } elseif (mb_strlen(trim($client)) > 120) {
            $erreurs['client'] = '120 caractères maximum';
        }

        $montant = $data['montant'] ?? null;
        $montantValide = is_int($montant) && $montant >= 0;
        if (is_string($montant) && preg_match('/\A\d+\z/', $montant)) {
            $montantValide = filter_var($montant, FILTER_VALIDATE_INT) !== false;
        }
        if (!$montantValide) {
            $erreurs['montant'] = 'entier positif attendu';
        }

        $statuts = ['en_attente', 'payee', 'expediee', 'annulee'];
        if (!is_string($data['statut'] ?? null) || !in_array($data['statut'], $statuts, true)) {
            $erreurs['statut'] = 'statut invalide';
        }

        $dateCmd = $data['date_cmd'] ?? null;
        $date = is_string($dateCmd) ? DateTime::createFromFormat('!Y-m-d', $dateCmd) : false;
        if (!$date || $date->format('Y-m-d') !== $dateCmd) {
            $erreurs['date_cmd'] = 'date AAAA-MM-JJ invalide';
        }

        return $erreurs;
    }

    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $pdo = Flight::db();
        $sql = 'SELECT * FROM commandes';
        if ($statut !== null) {
            $sql .= ' WHERE statut = :statut';
        }
        $sql .= ' ORDER BY id';
        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        } elseif ($decalage > 0) {
            $sql .= ' LIMIT -1 OFFSET :decalage';
        }

        $stmt = $pdo->prepare($sql);
        if ($statut !== null) {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        } elseif ($decalage > 0) {
            $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(?string $statut = null): int
    {
        $pdo = Flight::db();
        if ($statut === null) {
            return (int) $pdo->query('SELECT COUNT(*) FROM commandes')->fetchColumn();
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM commandes WHERE statut = :statut');
        $stmt->execute(['statut' => $statut]);

        return (int) $stmt->fetchColumn();
    }

    public static function trouver(int $id): ?array
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM commandes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        return $commande === false ? null : $commande;
    }

    public static function creer(array $data): int
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'INSERT INTO commandes (client, montant, statut, date_cmd)
             VALUES (:client, :montant, :statut, :date_cmd)'
        );
        $stmt->execute([
            'client' => $data['client'],
            'montant' => $data['montant'],
            'statut' => $data['statut'],
            'date_cmd' => $data['date_cmd'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare(
            'UPDATE commandes
             SET client = :client, montant = :montant, statut = :statut, date_cmd = :date_cmd
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'client' => $data['client'],
            'montant' => $data['montant'],
            'statut' => $data['statut'],
            'date_cmd' => $data['date_cmd'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('DELETE FROM commandes WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public static function statistiques(): array
    {
        $pdo = Flight::db();
        $stats = $pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
                    COALESCE(SUM(montant), 0) AS montant_total
             FROM commandes"
        )->fetch(PDO::FETCH_ASSOC);

        return $stats ?: ['total' => 0, 'en_attente' => 0, 'montant_total' => 0];
    }
}
