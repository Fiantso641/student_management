# Gestion des commandes — Flight PHP + SQLite

Application légère de gestion des commandes avec une interface web et une API REST JSON v1. Les commandes partagent le même modèle et la même base SQLite.

> L’interface web et l’API ne demandent pas d’authentification. Utilisez cette configuration pour le TP ou en local, pas pour exposer le service à Internet sans ajouter une authentification et des contrôles d’accès.

## Installation et lancement

Prérequis : PHP 8.1+ avec `pdo_sqlite` et Composer.

```bash
composer install
php -S localhost:8000 -t public
```

Ouvrir http://localhost:8000/commandes. Le fichier `database/gestion.sqlite` et la table `commandes` sont créés automatiquement.

## Interface web

- `GET /commandes` : consulter la liste et les statistiques.
- `POST /commandes` : enregistrer une commande (formulaire protégé par CSRF).

Champs : client, montant entier en Ariary, statut (`en_attente`, `payee`, `expediee`, `annulee`) et date `AAAA-MM-JJ`.

## API REST v1

Toutes les réponses sont en JSON.

| Méthode | URL | Résultat |
|---|---|---|
| GET | `/api/v1/commandes` | Liste des commandes (`200`) |
| GET | `/api/v1/commandes/{id}` | Lire une commande (`200`, sinon `404`) |
| POST | `/api/v1/commandes` | Créer (`201` et en-tête `Location`) |
| PUT | `/api/v1/commandes/{id}` | Modifier (`200`, `400` si données invalides, `404` si absente) |
| DELETE | `/api/v1/commandes/{id}` | Supprimer (`204` sans corps, `404` si absente) |

Exemple de création :

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \\
  -H 'Content-Type: application/json' \\
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
```

Les changements envoyés à l’API sont visibles sur la page web, car les deux utilisent `CommandeModel`.

## API REST v2

La v2 expose les mêmes opérations sous `/api/v2`, avec un contrat JSON distinct :

- les listes sont enveloppées dans `data` et `meta` et acceptent `page`, `limite` et `statut` ;
- la date est nommée `date_commande` ;
- le montant est un objet, par exemple `{"valeur":15000,"devise":"MGA"}` ;
- les erreurs comprennent un code, un message et les erreurs par champ dans `champs`.

Les deux versions réutilisent `CommandeModel` et gardent leurs présentateurs indépendants. Pour vérifier que les réponses v1 n’ont pas changé, démarrer le serveur puis exécuter `tests/v1.sh`.

## Structure principale

- `app/bootstrap.php` : initialisation Flight, SQLite et utilitaires web.
- `app/routes.php` : routes de l’interface commandes.
- `app/views/commandes.php` : page de gestion.
- `api/routes.php` : routes API versionnées séparément.
- `api/v1/CommandeControllerV1.php` : contrôleur API.
- `api/Reponse.php` : réponses JSON et erreurs.
- `models/CommandeModel.php` : accès aux données.
- `schema.sql` : schéma SQLite de référence.
- `public/index.php` : point d’entrée.
