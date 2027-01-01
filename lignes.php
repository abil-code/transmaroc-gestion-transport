<?php
// Gestion des lignes de bus (un bus + un chauffeur par ligne) – administrateur
$ADMIN_ONLY = true;
include 'includes/header.php';
$msg = ''; $edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM lignes WHERE id=?")->execute([(int)$_POST['id']]); $msg = 'Ligne supprimée.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $d  = [trim($_POST['nom']), trim($_POST['depart']), trim($_POST['arrivee']), $_POST['heure_aller'],
               $_POST['heure_retour'], (float)$_POST['tarif_mensuel'], (int)$_POST['bus_id'], (int)$_POST['chauffeur_id']];

        // Règle métier : un bus ou un chauffeur ne peut pas faire 2 lignes à la même heure
        $st = $pdo->prepare("SELECT COUNT(*) FROM lignes WHERE id<>? AND heure_aller=? AND (bus_id=? OR chauffeur_id=?)");
        $st->execute([$id, $_POST['heure_aller'], $d[6], $d[7]]);
        if ($d[5] < 0) {
            $msg = 'Le tarif doit être positif.';
        } elseif ($st->fetchColumn() > 0) {
            $msg = 'Conflit : ce bus ou ce chauffeur est déjà affecté à une autre ligne à la même heure.';
        } else {
            try {
                if ($id) {
                    $pdo->prepare("UPDATE lignes SET nom=?,depart=?,arrivee=?,heure_aller=?,heure_retour=?,tarif_mensuel=?,bus_id=?,chauffeur_id=? WHERE id=?")
                        ->execute([...$d, $id]);
                    $msg = 'Ligne modifiée.';
                } else {
                    $pdo->prepare("INSERT INTO lignes (nom,depart,arrivee,heure_aller,heure_retour,tarif_mensuel,bus_id,chauffeur_id) VALUES (?,?,?,?,?,?,?,?)")
                        ->execute($d);
                    $msg = 'Ligne ajoutée.';
                }
            } catch (PDOException $ex) { $msg = 'Erreur : données invalides (heure, bus ou chauffeur).'; }
        }
    }
}

if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM lignes WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
}

$bus = $pdo->query("SELECT id, CONCAT(matricule,' (',capacite,' places)') nom FROM bus WHERE etat='Disponible' ORDER BY matricule")->fetchAll();
$chf = $pdo->query("SELECT id, CONCAT(prenom,' ',nom) nom FROM chauffeurs WHERE disponible=1 ORDER BY nom")->fetchAll();

function select($name, $rows, $cur) {
    echo "<select name='$name' class='form-select' required>";
    foreach ($rows as $r) echo "<option value='".(int)$r['id']."' ".($cur==$r['id']?'selected':'').">".h($r['nom'])."</option>";
    echo "</select>";
}

$lignes = $pdo->query("SELECT l.*, b.matricule, b.capacite, CONCAT(c.prenom,' ',c.nom) chauffeur
   FROM lignes l JOIN bus b ON b.id=l.bus_id JOIN chauffeurs c ON c.id=l.chauffeur_id ORDER BY l.heure_aller")->fetchAll();
?>
<h2 class="page-title">Lignes de transport</h2>
<?php if ($msg): ?><div class="alert alert-info py-2"><?= h($msg) ?></div><?php endif; ?>
<div class="row g-4">
  <div class="col-lg-4">
    <form method="post" action="lignes.php" class="panel">
      <?= csrf_field() ?>
      <h5 class="mb-3"><?= $edit ? 'Modifier la ligne' : 'Ajouter une ligne' ?></h5>
      <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
      <div class="mb-3"><label class="form-label">Nom de la ligne</label><input name="nom" class="form-control" required value="<?= h($edit['nom'] ?? '') ?>"></div>
      <div class="mb-3"><label class="form-label">Départ (quartier / ville)</label><input name="depart" class="form-control" required value="<?= h($edit['depart'] ?? '') ?>"></div>
      <div class="mb-3"><label class="form-label">Arrivée</label><input name="arrivee" class="form-control" required value="<?= h($edit['arrivee'] ?? 'Campus universitaire') ?>"></div>
      <div class="row">
        <div class="col mb-3"><label class="form-label">Heure aller</label><input type="time" name="heure_aller" class="form-control" required value="<?= h(substr($edit['heure_aller'] ?? '',0,5)) ?>"></div>
        <div class="col mb-3"><label class="form-label">Heure retour</label><input type="time" name="heure_retour" class="form-control" required value="<?= h(substr($edit['heure_retour'] ?? '',0,5)) ?>"></div>
      </div>
      <div class="mb-3"><label class="form-label">Tarif mensuel (DH)</label><input type="number" step="any" min="0" name="tarif_mensuel" class="form-control" required value="<?= h($edit['tarif_mensuel'] ?? '') ?>"></div>
      <div class="mb-3"><label class="form-label">Bus</label><?php select('bus_id',$bus,$edit['bus_id']??0) ?></div>
      <div class="mb-3"><label class="form-label">Chauffeur</label><?php select('chauffeur_id',$chf,$edit['chauffeur_id']??0) ?></div>
      <button class="btn btn-amber"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
      <?php if ($edit): ?><a class="btn btn-light" href="lignes.php">Annuler</a><?php endif; ?>
    </form>
  </div>
  <div class="col-lg-8">
    <div class="panel"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th>Ligne</th><th>Trajet</th><th>Horaires</th><th>Bus</th><th>Chauffeur</th><th>Tarif</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lignes as $r): ?><tr>
        <td><strong><?= h($r['nom']) ?></strong></td>
        <td><?= h($r['depart']) ?> → <?= h($r['arrivee']) ?></td>
        <td><?= h(substr($r['heure_aller'],0,5)) ?> / <?= h(substr($r['heure_retour'],0,5)) ?></td>
        <td><?= h($r['matricule']) ?> <small class="text-muted">(<?= (int)$r['capacite'] ?> pl.)</small></td>
        <td><?= h($r['chauffeur']) ?></td>
        <td><?= h(number_format($r['tarif_mensuel'],0,',',' ')) ?> DH</td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-primary" href="lignes.php?edit=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i></a>
          <?= delete_form('lignes.php', $r['id'], 'Supprimer cette ligne et ses abonnements ?') ?>
        </td></tr>
      <?php endforeach; if (!$lignes): ?><tr><td colspan="7" class="text-muted">Aucune ligne.</td></tr><?php endif; ?>
      </tbody></table></div></div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
