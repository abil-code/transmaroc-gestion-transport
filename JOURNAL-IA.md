# Journal de bord – Usage de l'IA

> Ce journal décrit l'usage réel de l'IA. À relire et adapter avec vos propres mots avant le rendu.

| # | Outil | Ce qui a été demandé | Résultat | Erreur repérée / correction | Ce que nous avons appris |
|---|---|---|---|---|---|
| 1 | Claude | Générer un projet PHP/MySQL « organisation du transport » pour l'examen | Projet CRUD (chauffeurs, véhicules, clients, trajets, missions) | **Hors sujet** : notre sujet est le transport *universitaire*. Projet régénéré (étudiants, lignes, abonnements) | Toujours donner le sujet exact et le cahier des charges à l'IA |
| 2 | Claude | Aide pour lancer XAMPP | Étapes d'installation | MySQL ne démarrait pas (« Aria recovery failed »). Diagnostic via `mysql_error.log`, suppression des fichiers `aria_log*` après sauvegarde du dossier `data` | Lire les journaux d'erreur avant de modifier quoi que ce soit ; faire une sauvegarde |
| 3 | Claude | Mise en conformité avec le modèle du prof | Rôles admin/étudiant, jetons CSRF, `sql/base.sql`, README, AUDIT | Version initiale : suppression par lien GET (faille CSRF) → remplacée par formulaire POST + jeton ; `CREATE DATABASE` dans le SQL → retiré | Une fonctionnalité qui marche n'est pas forcément sûre |
| 4 | *(à compléter)* | | | | |

## Séance 9
*(à compléter : ce que vous avez demandé à l'IA, ce qui a été utile, ce qui était faux)*

## Séance 10
*(à compléter)*
