<?php
include 'includes/header.php';
$sqlRemplissage = "SELECT l.nom, l.depart, l.heure_aller, b.capacite,
   (SELECT COUNT(*) FROM abonnements a WHERE a.ligne_id=l.id AND a.statut='Actif' AND a.date_fin>=CURDATE()) inscrits
   FROM lignes l JOIN bus b ON b.id=l.bus_id ORDER BY l.heure_aller";

if (!is_admin()):
    // ===== Espace étudiant : ses propres abonnements uniquement =====
    $eid = (int)($_SESSION['user']['etudiant_id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM etudiants WHERE id=?"); $st->execute([$eid]); $etu = $st->fetch();
    $st = $pdo->prepare("SELECT a.*, l.nom ligne, l.depart, l.arrivee, l.heure_aller, l.heure_retour
       FROM abonnements a JOIN lignes l ON l.id=a.ligne_id WHERE a.etudiant_id=? ORDER BY a.date_debut DESC");
    $st->execute([$eid]); $mes = $st->fetchAll();
    $couleur = ['Actif'=>'success','Suspendu'=>'warning','Expiré'=>'secondary'];
?>
<h2 class="page-title">Mon espace</h2>
<?php if ($etu): ?>
<div class="panel mb-4">
  <h5><?= h($etu['prenom'].' '.$etu['nom']) ?></h5>
  <p class="mb-0 text-muted">CNE : <?= h($etu['cne']) ?> · Filière : <?= h($etu['filiere']) ?></p>
</div>
<?php endif; ?>
<div class="panel">
  <h5 class="mb-3">Mes abonnements</h5>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Ligne</th><th>Trajet</th><th>Horaires</th><th>Période</th><th>Montant</th><th>Statut</th></tr></thead><tbody>
    <?php foreach ($mes as $r): ?><tr>
      <td><?= h($r['ligne']) ?></td><td><?= h($r['depart']) ?> → <?= h($r['arrivee']) ?></td>
      <td><?= h(substr($r['heure_aller'],0,5)) ?> / <?= h(substr($r['heure_retour'],0,5)) ?></td>
      <td><?= h(date('d/m/Y', strtotime($r['date_debut']))) ?> → <?= h(date('d/m/Y', strtotime($r['date_fin']))) ?></td>
      <td><?= h(number_format($r['montant'],0,',',' ')) ?> DH <span class="badge text-bg-<?= $r['paye']?'success':'danger' ?>"><?= $r['paye']?'Payé':'Impayé' ?></span></td>
      <td><span class="badge text-bg-<?= $couleur[$r['statut']] ?>"><?= h($r['statut']) ?></span></td></tr>
    <?php endforeach; if (!$mes): ?><tr><td colspan="6" class="text-muted">Aucun abonnement. Contactez l'administration du transport.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
<?php include 'includes/footer.php'; exit; endif;

// ===== Tableau de bord administrateur =====
$count = fn($sql) => $pdo->query($sql)->fetchColumn();
$stats = [
  ['Étudiants inscrits',     $count("SELECT COUNT(*) FROM etudiants")],
  ['Abonnements actifs',     $count("SELECT COUNT(*) FROM abonnements WHERE statut='Actif' AND date_fin>=CURDATE()")],
  ['Lignes',                 $count("SELECT COUNT(*) FROM lignes")],
  ['Bus disponibles',        $count("SELECT COUNT(*) FROM bus WHERE etat='Disponible'")],
  ['Chauffeurs',             $count("SELECT COUNT(*) FROM chauffeurs")],
  ['Montant encaissé (DH)',  number_format($count("SELECT COALESCE(SUM(montant),0) FROM abonnements WHERE paye=1"),0,',',' ')],
];
$lignes = $pdo->query($sqlRemplissage)->fetchAll();
?>
<h2 class="page-title">Tableau de bord</h2>
<div class="row g-3 mb-4">
<?php foreach ($stats as [$l,$n]): ?>
  <div class="col-6 col-lg-4"><div class="stat"><div class="n"><?= h($n) ?></div><div class="l"><?= h($l) ?></div></div></div>
<?php endforeach; ?>
</div>
<div class="panel">
  <h5 class="mb-3">Remplissage des lignes</h5>
  <?php foreach ($lignes as $r): $p = min(100, round($r['inscrits'] / max(1,$r['capacite']) * 100)); ?>
    <div class="mb-3">
      <div class="d-flex justify-content-between flex-wrap">
        <strong><?= h($r['nom']) ?></strong>
        <span class="text-muted"><?= h($r['depart']) ?> → Campus · <?= h(substr($r['heure_aller'],0,5)) ?></span>
        <span><?= (int)$r['inscrits'] ?> / <?= (int)$r['capacite'] ?> places <?= $p>=100 ? '<span class="badge text-bg-danger">Complet</span>' : '' ?></span>
      </div>
      <div class="progress mt-1"><div class="progress-bar" style="width:<?= $p ?>%"></div></div>
    </div>
  <?php endforeach; if (!$lignes): ?><p class="text-muted">Aucune ligne.</p><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
