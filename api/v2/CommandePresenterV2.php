<?php
declare(strict_types=1);

class CommandePresenterV2
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => $commande['client'],
            'montant' => [
                'valeur' => (int) $commande['montant'],
                'devise' => 'MGA',
            ],
            'statut' => $commande['statut'],
            'date_commande' => $commande['date_cmd'],
        ];
    }
}
