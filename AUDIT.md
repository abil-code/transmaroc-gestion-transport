# Audit de sécurité

| Risque | Mesure dans le code | Fichier(s) | Statut |
|---|---|---|---|
| Injection SQL | Requêtes préparées PDO (`PDO::ATTR_EMULATE_PREPARES => false`) ; noms de tables via liste blanche | tous, `crud.php` | Corrigé |
| XSS | Toutes les sorties passent par `h()` (`htmlspecialchars`) | tous | Corrigé |
| CSRF | Jeton de session sur tous les formulaires POST, vérifié par `csrf_check()` ; suppressions en POST (plus de liens GET) | `includes/config.php`, pages | Corrigé |
| Mots de passe | Hachage `password_hash` / `password_verify` (bcrypt) | `sql/base.sql`, `login.php` | Corrigé |
| Fixation de session | `session_regenerate_id(true)` à la connexion ; cookie `HttpOnly` + `SameSite=Lax` | `login.php`, `includes/config.php` | Corrigé |
| Contrôle d'accès | `require_login()` / `require_admin()` ; un étudiant ne voit que ses propres abonnements (filtre sur `etudiant_id` de la session) | `includes/header.php`, `index.php` | Corrigé |
| Divulgation d'informations | Message de connexion générique ; erreur de base de données sans détails techniques | `login.php`, `includes/config.php` | Corrigé |
| Secrets dans Git | `includes/config.local.php` dans `.gitignore` | `.gitignore` | Corrigé |
| Validation des données | Contrôles serveur : durée 1–12, date valide, capacité > 0, statut dans une liste | `abonnements.php`, `crud.php` | Corrigé |
| Force brute sur le login | Aucune limitation | `login.php` | **Non traité** |
| HTTPS | Non configuré en local | — | **Non traité** |
| Changement de mot de passe | Non disponible | — | **Non traité** |
