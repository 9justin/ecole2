<?php
//  dashboard_tresorier.php  —  Tableau de bord du Trésorier
require_once 'includes/config.php';
requireRole('tresorier');

$pdo = getPDO();

// Stats
$total    = (int)$pdo->query("SELECT COUNT(*) FROM eleves")->fetchColumn();
$bank     = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE mode_paiement='Virement bancaire'")->fetchColumn();
$cash     = (int)$pdo->query("SELECT COUNT(*) FROM eleves WHERE mode_paiement='Espèces'")->fetchColumn();
$collected = (float)$pdo->query("SELECT COALESCE(SUM(montant_verse),0) FROM eleves")->fetchColumn();
$totalDu  = (float)$pdo->query("SELECT COALESCE(SUM(frais_total),0) FROM eleves WHERE frais_total>0")->fetchColumn();
$solde    = $totalDu > 0 ? $totalDu - $collected : null;

// Stats par classe
$statsClasse = $pdo->query(
    "SELECT classe,
            COUNT(*) as nb,
            SUM(montant_verse) as collecte,
            SUM(CASE WHEN frais_total>0 THEN frais_total ELSE 0 END) as total_du
     FROM eleves GROUP BY classe ORDER BY classe"
)->fetchAll();

// Derniers paiements
$derniersEleves = $pdo->query(
    "SELECT * FROM eleves ORDER BY inscrit_le DESC LIMIT 8"
)->fetchAll();

$pageTitle = 'Tableau de bord — Trésorier';
require_once 'includes/header.php';
?>

<div class="wrap-lg">

  <div class="page-title">💼 Tableau de bord — Trésorier</div>
  <div class="page-sub"><?= clean(getEmail()) ?></div>

  <!-- Statistiques -->
  <div class="stat-row">
    <div class="statbox">
      <div class="statbox-ico">🎓</div>
      <div class="statbox-val"><?= $total ?></div>
      <div class="statbox-lbl">Élèves inscrits</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">💰</div>
      <div class="statbox-val"><?= number_format($collected,0,',',' ') ?></div>
      <div class="statbox-lbl">FCFA collectés</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">🏦</div>
      <div class="statbox-val"><?= $bank ?></div>
      <div class="statbox-lbl">Paiements bancaires</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">💵</div>
      <div class="statbox-val"><?= $cash ?></div>
      <div class="statbox-lbl">Paiements espèces</div>
    </div>
    <?php if ($solde !== null): ?>
    <div class="statbox">
      <div class="statbox-ico">⚖️</div>
      <div class="statbox-val" style="color:<?= $solde > 0 ? '#F87171' : '#4EDB8A' ?>">
        <?= number_format(abs($solde),0,',',' ') ?>
      </div>
      <div class="statbox-lbl">FCFA <?= $solde > 0 ? 'restant dû' : 'surplus' ?></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Récapitulatif par classe -->
  <?php if (!empty($statsClasse)): ?>
  <div style="margin-bottom:26px;">
    <div class="sec-title">
      📊 Récapitulatif financier par classe
      <div class="sec-actions">
        <a href="paiements.php" class="btn btn-outline" style="padding:6px 14px;font-size:.78rem;">
          Registre complet →
        </a>
      </div>
    </div>
    <div class="tbl-wrap">
      <table>
        <thead>
          <tr>
            <th>Classe</th>
            <th>Nb élèves</th>
            <th>Collecté</th>
            <th>Total dû</th>
            <th>Solde restant</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($statsClasse as $sc):
            $reste = $sc['total_du'] > 0 ? (float)$sc['total_du'] - (float)$sc['collecte'] : null;
          ?>
            <tr>
              <td><strong><?= clean($sc['classe']) ?></strong></td>
              <td class="td-amber"><?= $sc['nb'] ?></td>
              <td class="td-green"><?= fcfa((float)$sc['collecte']) ?></td>
              <td class="td-muted"><?= $sc['total_du'] > 0 ? fcfa((float)$sc['total_du']) : '—' ?></td>
              <td>
                <?php if ($reste === null): ?>
                  <span class="td-muted">—</span>
                <?php elseif ($reste <= 0): ?>
                  <span class="td-green">✅ Soldé</span>
                <?php else: ?>
                  <span class="td-red"><?= fcfa($reste) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <a href="liste_eleves.php?classe=<?= urlencode($sc['classe']) ?>"
                   class="btn btn-ghost" style="padding:5px 12px;font-size:.75rem;">Voir →</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

  <!-- Derniers paiements -->
  <div>
    <div class="sec-title">
      🕐 Derniers paiements enregistrés
      <div class="sec-actions">
        <a href="paiements.php" class="btn btn-outline" style="padding:6px 14px;font-size:.78rem;">
          Tout voir →
        </a>
        <a href="inscription.php" class="btn btn-amber" style="padding:6px 14px;font-size:.78rem;">
          ✍️ Nouvelle inscription
        </a>
      </div>
    </div>

    <?php if (empty($derniersEleves)): ?>
      <div class="empty-box"><span class="empty-ico">💳</span>Aucun paiement enregistré.</div>
    <?php else: ?>
      <div class="tbl-wrap">
        <table>
          <thead>
            <tr>
              <th>N° Reçu</th>
              <th>Élève</th>
              <th>Classe</th>
              <th>Mode</th>
              <th>Montant versé</th>
              <th>Solde</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($derniersEleves as $e):
              $ft    = (float)$e['frais_total'];
              $mv    = (float)$e['montant_verse'];
              $reste = $ft > 0 ? $ft - $mv : null;
            ?>
              <tr>
                <td class="td-amber-l"><?= clean($e['recu_num']) ?></td>
                <td><strong><?= clean($e['prenom']) . ' ' . clean($e['nom']) ?></strong></td>
                <td><?= clean($e['classe']) ?></td>
                <td>
                  <span class="badge <?= $e['mode_paiement']==='Virement bancaire' ? 'badge-bank' : 'badge-cash' ?>">
                    <?= $e['mode_paiement']==='Virement bancaire' ? '🏦' : '💵' ?>
                    <?= clean($e['mode_paiement']) ?>
                  </span>
                </td>
                <td class="td-amber"><?= fcfa($mv) ?></td>
                <td>
                  <?php if ($reste===null): ?>
                    <span class="td-muted">—</span>
                  <?php elseif ($reste<=0): ?>
                    <span class="td-green">✅ Soldé</span>
                  <?php else: ?>
                    <span class="td-red"><?= fcfa($reste) ?></span>
                  <?php endif; ?>
                </td>
                <td class="td-muted"><?= fmtDatetime($e['inscrit_le']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>
