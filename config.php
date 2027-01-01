<?php
// Configuration + fonctions de sécurité communes
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Paramètres par défaut (XAMPP). Pour de vrais mots de passe, créer includes/config.local.php
// (fichier ignoré par Git) : <?php return ['db'=>'...', 'user'=>'...', 'pass'=>'...'];
$cfg = ['host' => 'localhost', 'db' => 'transport_univ', 'user' => 'root', 'pass' => ''];
if (file_exists(__DIR__ . '/config.local.php')) {
    $cfg = array_merge($cfg, require __DIR__ . '/config.local.php');
}

try {
    $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['db']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Message générique : on ne divulgue pas les détails techniques
    die("Connexion à la base impossible. Vérifiez includes/config.php et importez sql/base.sql.");
}

// Échappement des sorties (protection XSS)
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Jeton CSRF
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Requête refusée (jeton CSRF invalide). Rechargez la page.');
    }
}

// Contrôle d'accès
function is_admin() { return ($_SESSION['user']['role'] ?? '') === 'admin'; }
function require_login() {
    if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
}
function require_admin() {
    require_login();
    if (!is_admin()) { http_response_code(403); die('Accès réservé à l\'administrateur.'); }
}

// Bouton de suppression (formulaire POST + jeton CSRF)
function delete_form($action, $id, $confirm) {
    return '<form method="post" action="' . h($action) . '" class="d-inline" onsubmit="return confirm(\'' . h($confirm) . '\')">'
         . csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$id . '">'
         . '<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>';
}
