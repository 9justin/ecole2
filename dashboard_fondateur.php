<?php
require_once 'includes/config.php';
requireRole('fondateur');

$pdo = getPDO();

// Stats
$total     = (int)$pdo->query("SELECT COUNT(*) FROM eleves")->fetchColumn();
$bank      = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE mode_paiement='Virement bancaire'")->fetchColumn();
$cash      = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE mode_paiement='Espèces'")->fetchColumn();
$montantT  = (float)$pdo->query("SELECT COALESCE(SUM(montant_verse),0) FROM eleves")->fetchColumn();
$nonLu     = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();

// Répartition par classe
$statsClasse = $pdo->query(
    "SELECT classe, COUNT(*) as nb, SUM(montant_verse) as total
     FROM eleves GROUP BY classe ORDER BY classe"
)->fetchAll();

// ✅ Toutes les colonnes de l'élève pour la fiche détail
$derniersNotifs = $pdo->query(
    "SELECT n.*,
            e.prenom, e.nom, e.classe,
            e.nom_parent, e.telephone, e.mode_paiement, e.montant_verse, e.inscrit_le
     FROM notifications n JOIN eleves e ON e.id = n.eleve_id
     ORDER BY n.cree_le DESC LIMIT 5"
)->fetchAll();

// 5 dernières inscriptions
$derniersEleves = $pdo->query(
    "SELECT * FROM eleves ORDER BY inscrit_le DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Tableau de bord — Fondateur';
require_once 'includes/header.php';
?>

<style>
/* ── Carte notification compacte ─────────────────────────── */
.notif-card {
  border: 1px solid var(--border, rgba(0,0,0,.07));
  border-radius: 10px;
  margin-bottom: 8px;
  overflow: hidden;
  background: var(--card-bg, rgba(0,0,0,.07));
  transition: box-shadow .2s;
}
.notif-card:hover { box-shadow: 0 2px 14px rgba(0,0,0,.07); }
.notif-card.unread { border-left: 3px solid #f59e0b; }

/* ── En-tête cliquable ───────────────────────────────────── */
.nc-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  cursor: pointer;
  user-select: none;
}
.nc-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; background:#f59e0b; }
.nc-dot.old { background:#d1d5db; }

.nc-summary { flex:1; min-width:0; }
.nc-title { font-size:.82rem; font-weight:600; color:var(--text,#111); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.nc-meta  { font-size:.71rem; color:var(--muted,#6b7280); margin-top:1px; }

.nc-badge { font-size:.65rem; padding:2px 8px; border-radius:99px; font-weight:700; flex-shrink:0; }
.nc-badge.new { background:#fef3c7; color:#92400e; }
.nc-badge.old { background:#f3f4f6; color:#6b7280; }

.nc-arrow { font-size:.7rem; color:var(--muted,#9ca3af); transition:transform .25s; flex-shrink:0; }
.notif-card.open .nc-arrow { transform:rotate(180deg); }

/* ── Panneau détail accordéon ────────────────────────────── */
.nc-detail {
  max-height: 0;
  overflow: hidden;
  transition: max-height .32s ease, padding .32s ease;
  padding: 0 14px;
  border-top: 0px solid var(--border, #121213);
}
.notif-card.open .nc-detail {
  max-height: 500px;
  padding: 12px 14px 16px;
  border-top-width: 1px;
}

/* Message */
.nc-msg {
  background: var(--bg-soft,#f9fafb);
  border-left: 3px solid #131212;
  border-radius: 4px;
  padding: 8px 11px;
  font-size: .78rem;
  color: var(--text,#374151);
  line-height: 1.55;
  margin-bottom: 12px;
}
.notif-card:not(.unread) .nc-msg { border-left-color:#d1d5db; }

/* Fiche élève */
.nc-section-lbl { font-size:.67rem; text-transform:uppercase; letter-spacing:.06em; color:var(--muted,#9ca3af); margin-bottom:8px; }
.nc-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(155px,1fr)); gap:8px 16px; }
.nc-field .lbl { display:block; font-size:.67rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted,#9ca3af); margin-bottom:2px; }
.nc-field .val { font-size:.8rem; font-weight:600; color:var(--text,#111); }
</style>

<div class="wrap-lg">

  <div class="page-title">👑 Tableau de bord — Fondateur</div>
  <div class="page-sub"><?= clean(getEmail()) ?></div>

  <!-- Statistiques -->
  <div class="stat-row">
    <div class="statbox"><div class="statbox-ico">🎓</div><div class="statbox-val"><?= $total ?></div><div class="statbox-lbl">Élèves inscrits</div></div>
    <div class="statbox"><div class="statbox-ico">🏦</div><div class="statbox-val"><?= $bank ?></div><div class="statbox-lbl">Paiements bancaires</div></div>
    <div class="statbox"><div class="statbox-ico">💵</div><div class="statbox-val"><?= $cash ?></div><div class="statbox-lbl">Paiements espèces</div></div>
    <div class="statbox"><div class="statbox-ico">💰</div><div class="statbox-val"><?= number_format($montantT,0,',',' ') ?></div><div class="statbox-lbl">FCFA collectés</div></div>
    <div class="statbox"><div class="statbox-ico">🔔</div><div class="statbox-val"><?= $nonLu ?></div><div class="statbox-lbl">Notifications non lues</div></div>
  </div>

  <!-- Répartition par classe -->
  <?php if (!empty($statsClasse)): ?>
  <div style="margin-bottom:26px;">
    <div class="sec-title">🏫 Répartition par classe
      <div class="sec-actions"><a href="liste_eleves.php" class="btn btn-outline" style="padding:6px 14px;font-size:.78rem;">Voir la liste complète →</a></div>
    </div>
    <div class="tbl-wrap">
      <table>
        <thead><tr><th>Classe</th><th>Nb élèves</th><th>Montant collecté</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($statsClasse as $sc): ?>
            <tr>
              <td><strong><?= clean($sc['classe']) ?></strong></td>
              <td class="td-amber"><?= $sc['nb'] ?></td>
              <td class="td-green"><?= fcfa((float)$sc['total']) ?></td>
              <td><a href="liste_eleves.php?classe=<?= urlencode($sc['classe']) ?>" class="btn btn-ghost" style="padding:5px 12px;font-size:.75rem;">Voir →</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- ✅ Notifications en accordéon -->
  <div style="margin-bottom:26px;">
    <div class="sec-title">🔔 Dernières notifications
      <div class="sec-actions"><a href="notifications.php" class="btn btn-outline" style="padding:6px 14px;font-size:.78rem;">Toutes les notifications →</a></div>
    </div>

    <?php if (empty($derniersNotifs)): ?>
      <div class="empty-box"><span class="empty-ico">🔕</span>Aucune notification.</div>
    <?php else: ?>
      <div>
        <?php foreach ($derniersNotifs as $n):
          $isNew    = ($n['lu'] == 0);
          $modeIco  = ($n['mode_paiement'] === 'Virement bancaire') ? '🏦' : '💵';
          $badgePay = ($n['mode_paiement'] === 'Virement bancaire') ? 'badge-bank' : 'badge-cash';
        ?>
          <div class="notif-card <?= $isNew ? 'unread' : '' ?>" data-id="<?= (int)$n['id'] ?>">

            <!-- Ligne compacte -->
            <div class="nc-header" onclick="toggleNotif(this)">
              <div class="nc-dot <?= $isNew ? '' : 'old' ?>"></div>
              <div class="nc-summary">
                <div class="nc-title"><?= clean($n['titre']) ?></div>
                <div class="nc-meta">
                  <?= clean($n['prenom']) . ' ' . clean($n['nom']) ?>
                  &nbsp;·&nbsp; <?= clean($n['classe']) ?>
                  &nbsp;·&nbsp; ⏱ <?= fmtDatetime($n['cree_le']) ?>
                </div>
              </div>
              <span class="nc-badge <?= $isNew ? 'new' : 'old' ?>"><?= $isNew ? 'Nouveau' : 'Lu' ?></span>
              <span class="nc-arrow">▼</span>
            </div>

            <!-- Détail (caché par défaut) -->
            <div class="nc-detail">
                <div class="notif-bd"><?= $n['message'] ?></div>
              <div class="nc-section-lbl">👤 Informations de l'élève</div>
              <div class="nc-grid">
                <div class="nc-field"><span class="lbl">Nom complet</span><span class="val"><?= clean($n['prenom']) . ' ' . clean($n['nom']) ?></span></div>
                <div class="nc-field"><span class="lbl">Classe</span><span class="val"><?= clean($n['classe']) ?></span></div>
                <div class="nc-field"><span class="lbl">Parent / Tuteur</span><span class="val"><?= clean($n['nom_parent']) ?></span></div>
                <div class="nc-field"><span class="lbl">Téléphone</span><span class="val"><?= clean($n['telephone']) ?></span></div>
                <div class="nc-field">
                  <span class="lbl">Paiement</span>
                  <span class="val"><span class="badge <?= $badgePay ?>" style="font-size:.72rem;"><?= $modeIco ?> <?= clean($n['mode_paiement']) ?></span></span>
                </div>
                <div class="nc-field"><span class="lbl">Montant versé</span><span class="val td-amber"><?= fcfa((float)$n['montant_verse']) ?></span></div>
                <div class="nc-field"><span class="lbl">Inscrit le</span><span class="val"><?= fmtDatetime($n['inscrit_le']) ?></span></div>
              </div>
            </div>

          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Dernières inscriptions -->
  <div>
    <div class="sec-title">🕐 Dernières inscriptions
      <div class="sec-actions"><a href="liste_eleves.php" class="btn btn-outline" style="padding:6px 14px;font-size:.78rem;">Liste complète →</a></div>
    </div>

    <?php if (empty($derniersEleves)): ?>
      <div class="empty-box"><span class="empty-ico">🎓</span>Aucune inscription.</div>
    <?php else: ?>
      <div class="tbl-wrap">
        <table>
          <thead><tr><th>Élève</th><th>Classe</th><th>Parent</th><th>Téléphone</th><th>Paiement</th><th>Montant</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($derniersEleves as $e): ?>
              <tr>
                <td><strong><?= clean($e['prenom']) . ' ' . clean($e['nom']) ?></strong></td>
                <td><?= clean($e['classe']) ?></td>
                <td><?= clean($e['nom_parent']) ?></td>
                <td><?= clean($e['telephone']) ?></td>
                <td>
                  <span class="badge <?= $e['mode_paiement'] === 'Virement bancaire' ? 'badge-bank' : 'badge-cash' ?>">
                    <?= $e['mode_paiement'] === 'Virement bancaire' ? '🏦' : '💵' ?>
                    <?= clean($e['mode_paiement']) ?>
                  </span>
                </td>
                <td class="td-amber"><?= fcfa((float)$e['montant_verse']) ?></td>
                <td class="td-muted"><?= fmtDatetime($e['inscrit_le']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<script>
function toggleNotif(header) {
  const card    = header.closest('.notif-card');
  const wasOpen = card.classList.contains('open');

  // Ferme toutes les cartes ouvertes
  document.querySelectorAll('.notif-card.open').forEach(c => c.classList.remove('open'));

  if (!wasOpen) {
    card.classList.add('open');

    // Marque comme lue via AJAX si encore nouvelle
    if (card.classList.contains('unread')) {
      fetch('mark_notif_read.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body   : 'id=' + encodeURIComponent(card.dataset.id)
      }).then(r => {
        if (r.ok) {
          card.classList.remove('unread');
          card.querySelector('.nc-dot').classList.add('old');
          const b = card.querySelector('.nc-badge');
          b.textContent = 'Lu';
          b.className   = 'nc-badge old';
        }
      });
    }
  }
}
</script>

<?php require_once 'includes/footer.php'; ?>
