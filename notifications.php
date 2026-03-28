<?php
// ================================================================
//  notifications.php  —  Toutes les notifications (fondateur)
// ================================================================
require_once 'includes/config.php';
requireRole('fondateur');

$pdo = getPDO();

// Marquer comme lu si demandé
if (isset($_GET['mark_all'])) {
    $pdo->exec("UPDATE notifications SET lu=1 WHERE lu=0");
    header('Location: notifications.php?ok=1'); exit;
}
if (isset($_GET['mark']) && is_numeric($_GET['mark'])) {
    $pdo->prepare("UPDATE notifications SET lu=1 WHERE id=?")->execute([(int)$_GET['mark']]);
    header('Location: notifications.php'); exit;
}

// Filtre lu/non-lu
$filtre = $_GET['filtre'] ?? 'all';
$sql    = "SELECT n.*, e.prenom, e.nom, e.classe
           FROM notifications n JOIN eleves e ON e.id=n.eleve_id";
if ($filtre === 'unread') $sql .= " WHERE n.lu=0";
if ($filtre === 'read')   $sql .= " WHERE n.lu=1";
$sql .= " ORDER BY n.cree_le DESC";

$notifs  = $pdo->query($sql)->fetchAll();
$nonLu   = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();

$pageTitle = 'Notifications';
require_once 'includes/header.php';
?>

<div class="wrap-lg">

  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:6px;">
    <div>
      <div class="page-title">🔔 Notifications</div>
      <div class="page-sub">
        <?= count($notifs) ?> notification<?= count($notifs) > 1 ? 's' : '' ?>
        <?= $nonLu > 0 ? " — <strong style='color:#4EDB8A'>$nonLu non lue(s)</strong>" : '' ?>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <?php if ($nonLu > 0): ?>
        <a href="notifications.php?mark_all=1" class="btn btn-green" onclick="return confirm('Marquer toutes les notifications comme lues ?')">
          ✓ Tout marquer comme lu
        </a>
      <?php endif; ?>
      <a href="dashboard_fondateur.php" class="btn btn-ghost">← Tableau de bord</a>
    </div>
  </div>

  <?php if (isset($_GET['ok'])): ?>
    <div class="alert alert-ok auto-close">✓ Toutes les notifications ont été marquées comme lues.</div>
  <?php endif; ?>

  <!-- Filtres -->
  <div style="display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;">
    <a href="notifications.php?filtre=all"    class="btn <?= $filtre==='all'    ? 'btn-amber' : 'btn-ghost' ?>" style="padding:7px 16px;font-size:.8rem;">Toutes (<?= (int)$pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn() ?>)</a>
    <a href="notifications.php?filtre=unread" class="btn <?= $filtre==='unread' ? 'btn-amber' : 'btn-ghost' ?>" style="padding:7px 16px;font-size:.8rem;">Non lues (<?= $nonLu ?>)</a>
    <a href="notifications.php?filtre=read"   class="btn <?= $filtre==='read'   ? 'btn-amber' : 'btn-ghost' ?>" style="padding:7px 16px;font-size:.8rem;">Lues</a>
  </div>

  <!-- Liste -->
  <?php if (empty($notifs)): ?>
    <div class="empty-box">
      <span class="empty-ico">🔕</span>
      Aucune notification <?= $filtre==='unread' ? 'non lue' : ($filtre==='read' ? 'lue' : '') ?>.
    </div>
  <?php else: ?>
    <div class="notif-list">
      <?php foreach ($notifs as $n): ?>
        <div class="notif <?= $n['lu'] == 0 ? 'unread' : '' ?>">
          <div class="notif-dot <?= $n['lu'] == 0 ? '' : 'old' ?>"></div>
          <div class="notif-cnt">
            <div class="notif-hd"><?= clean($n['titre']) ?></div>
            <div class="notif-bd"><?= clean($n['message']) ?></div>
            <div class="notif-ft">
              <span class="notif-time">⏱ <?= fmtDatetime($n['cree_le']) ?></span>
              <div style="display:flex;gap:8px;align-items:center;">
                <span class="nbadge <?= $n['lu'] == 0 ? 'nbadge-new' : 'nbadge-old' ?>">
                  <?= $n['lu'] == 0 ? 'Nouveau' : 'Lu' ?>
                </span>
                <?php if ($n['lu'] == 0): ?>
                  <a href="notifications.php?mark=<?= $n['id'] ?>"
                     style="font-size:.7rem;color:var(--muted);text-decoration:underline;">
                    Marquer comme lu
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
