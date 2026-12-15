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

