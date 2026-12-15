# Suivi du TP Webservice

## Partie 6 — Versionnement de l’API


| Changement | Classification | Justification |
|---|---|---|
| Ajouter le champ `email` dans la réponse | Compatible | Les champs existants restent inchangés ; un client qui ne connaît pas ce nouveau champ peut continuer à ignorer le champ ajouté. |
| Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui lisent `date_cmd` ne trouveront plus cette propriété. |
| Remplacer `montant: 15000` par `{ "valeur": 15000, "devise": "MGA" }` | Cassant | La propriété `montant` change de type et de structure ; les clients qui attendent un nombre ne peuvent plus la traiter de la même façon. |
| Ajouter le paramètre facultatif `?statut=payee` à la liste | Compatible | Les requêtes existantes sans ce paramètre gardent leur comportement ; le filtre ne s’applique que lorsqu’il est demandé. |
| Entourer la liste d’un objet `{ "data": [...] }` | Cassant | Le type de la réponse racine passe d’un tableau à un objet ; les clients qui parcourent directement le tableau échouent. |
| Renvoyer `404` au lieu de `200` avec une liste vide | Cassant | Les clients qui traitent une liste vide comme une lecture réussie recevront désormais une erreur HTTP. |

## Partie 7 — Version 2

La v2 est publiée sous `/api/v2` et transforme les commandes avec un présentateur propre à cette version. Elle enveloppe les listes dans `data` et `meta`, renomme `date_cmd` en `date_commande`, représente le montant avec sa devise MGA, ajoute pagination et filtre de statut et fournit des erreurs détaillées par champ. La v1 reste disponible sous `/api/v1`.

### Questions

1. **Pourquoi ne pas dupliquer le SQL entre v1 et v2 ?** Les deux versions lisent et modifient les mêmes commandes avec `CommandeModel`. Les présentateurs ne changent que leur représentation JSON, tandis que le modèle conserve l’accès commun aux données.
2. **Où ajouter une nouvelle règle de validation ?** Dans `CommandeModel::valider()`, appelée par le formulaire web et les contrôleurs API v1/v2. La règle métier ne se modifie donc qu’à un seul endroit ; le contrôleur v2 adapte ensuite la présentation des erreurs à son format.
3. **Quel changement pouvait être ajouté à la v1 sans la casser ?** Le filtre facultatif `?statut=payee` : sans ce paramètre, les requêtes existantes auraient gardé leur comportement. Le TP le réserve à la v2 pour garder le contrat v1 inchangé et regrouper les nouvelles capacités dans la nouvelle version.

Le script `tests/v1.sh` conserve sept réponses de référence et les compare à chaque exécution afin de vérifier que la v1 reste inchangée.

