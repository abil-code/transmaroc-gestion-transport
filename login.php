<?php
require_once 'includes/config.php';
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['mot_de_passe'] ?? '', $u['mot_de_passe'])) {
        session_regenerate_id(true);   // évite la fixation de session
        $_SESSION['user'] = ['id' => $u['id'], 'nom' => $u['nom'], 'role' => $u['role'], 'etudiant_id' => $u['etudiant_id']];
        header('Location: index.php'); exit;
    }
    $erreur = 'Email ou mot de passe incorrect.';   // message volontairement générique
}
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion – UniBus</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="css/style.css" rel="stylesheet"></head>
<body><div class="login-wrap"><form method="post" class="login-card">
<?= csrf_field() ?>
<h3 class="fw-bold mb-1"><i class="bi bi-bus-front-fill" style="color:var(--amber)"></i> UniBus</h3>
<p class="text-muted mb-4">Gestion du transport universitaire</p>
<?php if ($erreur): ?><div class="alert alert-danger py-2"><?= h($erreur) ?></div><?php endif; ?>
<div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Mot de passe</label><input type="password" name="mot_de_passe" class="form-control" required></div>
<button class="btn btn-amber w-100">Se connecter</button>
<p class="text-center mt-3 mb-0"><a href="public.php">Consulter les lignes et horaires</a></p>
</form></div></body></html>
