# Gestion des étudiants — Flight PHP + SQLite

Fonctionnalités : authentification par rôles, tableau de bord, gestion des commandes (création et consultation), gestion des étudiants
(date de naissance, e-mail unique, recherche, filtres, tri et pagination), corbeille avec
restauration, journal d'audit administrateur, préférences par compte (français/anglais et alertes)
et reprise hors ligne du formulaire d'ajout sans doublon.

## À compléter (cherche `TODO`)

| Fichier | Valeur | Rôle |
|---|---|---|
| `config.php` | `ETU000000` | Ton numéro ETU (navbar + footer) |
| `config.php` | `username` | Nom d'utilisateur de l'administrateur |
| `config.php` | `ChangeMe123!` | Mot de passe initial de l'administrateur |
| `app/views/students/form.php` | `ETU000123` | Exemple de format de matricule (facultatif) |

## Installation

Prérequis : PHP 8.1+ (extension `pdo_sqlite` activée) et [Composer](https://getcomposer.org).

```bash
composer install
php -S localhost:8000 -t public
```

Ouvre http://localhost:8000 et connecte-toi avec le `username` / mot de passe de `config.php`.

Rôles disponibles :

| Rôle | Consultation | Ajout / modification | Suppression |
|---|---:|---:|---:|
| `admin` | Oui | Oui | Oui |
| `gestionnaire` | Oui | Oui | Non |
| `lecteur` | Oui | Non | Non |

Comptes de démonstration configurables dans `config.php` :

- Administrateur : `username` / `ChangeMe123!`
- Gestionnaire : `gestionnaire` / `Gestion123!`
- Lecteur : `lecteur` / `Lecture123!`

Au premier lancement, `database/gestion.sqlite` est créé automatiquement avec les comptes
configurés et 5 étudiants de démonstration (désactivable avec `'seed_demo' => false`).
Les étudiants supprimés sont conservés dans la corbeille; seul l'administrateur peut les effacer
définitivement. La restauration est disponible pour les rôles `admin` et `gestionnaire`.

Le journal `/admin/journal` (administrateur seulement) conserve les connexions réussies/échouées,
les déconnexions, les changements de profil et les opérations sur les étudiants. Il ne contient
ni mot de passe ni jeton.

Les préférences se règlent depuis `/preferences` et sont enregistrées par compte dans SQLite;
elles sont donc retrouvées après reconnexion ou depuis un autre navigateur. Le formulaire de création
d'étudiant conserve sa saisie dans l'onglet s'il perd la connexion. Un jeton d'envoi idempotent
empêche de créer un second étudiant lorsque le serveur a reçu la première requête mais que la réponse
n'a pas atteint le navigateur.

L'alerte adaptée au contexte étudiant indique le nombre d'étudiants dans la corbeille et mène à celle-ci.
Les alertes de stock et de commandes en retard ne s'appliquent pas à cette application.

> Pour changer le compte admin après le premier lancement, supprime `database/gestion.sqlite` et relance.

## Apache

Pointe le DocumentRoot vers le dossier `public/` (le `.htaccess` fait la réécriture vers `index.php`).

## Structure

```
config.php
composer.json
app/bootstrap.php     # session, SQLite, tables, utilitaires
app/routes.php        # toutes les routes
app/views/            # layout, login, dashboard, commandes, profil, préférences, étudiants, journal
public/index.php      # point d'entrée
public/css/style.css
schema.sql            # schéma SQLite de référence
seed.sql              # étudiants de démonstration
database/             # fichier SQLite (auto-créé)
```

## Routes

| Méthode | URL | Rôle |
|---|---|---|
| GET/POST | `/login` | Connexion |
| POST | `/logout` | Déconnexion (protégée par CSRF) |
| GET | `/dashboard` | Tableau de bord |
| GET/POST | `/commandes` | Consulter et enregistrer des commandes (admin, gestionnaire pour l’ajout) |
| GET | `/students?q=&filiere=&niveau=&sort=&direction=&page=` | Liste, recherche, filtres, tri et pagination |
| GET/POST | `/students/create`, `/students` | Ajout |
| GET/POST | `/students/{id}/edit` | Modification |
| POST | `/students/{id}/delete` | Mise en corbeille |
| GET | `/students/trash` | Corbeille (admin, gestionnaire) |
| POST | `/students/{id}/restore` | Restauration (admin, gestionnaire) |
| POST | `/students/{id}/purge` | Suppression définitive (admin seulement) |
| GET | `/admin/journal` | Journal filtrable et paginé (admin seulement) |
| GET/POST | `/profile` | Modifier son nom d'utilisateur et son mot de passe |
| GET/POST | `/preferences` | Langue (français/anglais) et alertes du tableau de bord |

## Fonctions non implémentées

L'inscription publique, la réinitialisation de mot de passe par e-mail, la vérification d'adresse
e-mail et la gestion hors ligne de l'ensemble de l'application ne sont pas incluses. La reprise
hors ligne couvre uniquement la création d'étudiant. La page des commandes permet leur création et
leur consultation; la modification et la suppression des commandes ne sont pas incluses.
