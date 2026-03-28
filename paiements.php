<?php
// ================================================================
//  paiements.php  —  Registre complet des paiements (trésorier)
// ================================================================
require_once 'includes/config.php';
requireLogin(); // fondateur et trésorier peuvent voir

$pdo = getPDO();

// ── Filtres ───────────────────────────────────────────────────
$filtreClasse = trim($_GET['classe'] ?? '');
$filtreMode   = trim($_GET['mode']   ?? '');
$filtreSearch = trim($_GET['q']      ?? '');
$filtreSolde  = trim($_GET['solde']  ?? '');

$classesDispos = $pdo->query("SELECT DISTINCT classe FROM eleves ORDER BY classe")->fetchAll(PDO::FETCH_COLUMN);

// Requête
$sql    = 'SELECT * FROM eleves WHERE 1=1';
$params = [];

if ($filtreClasse) { $sql .= ' AND classe=?';        $params[] = $filtreClasse; }
if ($filtreMode)   { $sql .= ' AND mode_paiement=?'; $params[] = $filtreMode; }
if ($filtreSearch) {
    $sql .= ' AND (nom LIKE ? OR prenom LIKE ? OR recu_num LIKE ?)';
    $s = '%'.$filtreSearch.'%'; $params = array_merge($params, [$s,$s,$s]);
}
if ($filtreSolde === 'solde') {
    $sql .= ' AND frais_total > 0 AND montant_verse < frais_total';
}
if ($filtreSolde === 'solde') {
    // déjà géré
}
$sql .= ' ORDER BY classe, nom, prenom';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Grouper par classe
$grouped      = [];
foreach ($rows as $r) $grouped[$r['classe']][] = $r;

// Totaux globaux
$totalMontant = array_sum(array_column($rows, 'montant_verse'));
$totalDu      = array_sum(array_column($rows, 'frais_total'));
$soldeGlobal  = $totalDu > 0 ? $totalDu - $totalMontant : null;
$nbBank       = count(array_filter($rows, fn($r) => $r['mode_paiement']==='Virement bancaire'));
$nbCash       = count(array_filter($rows, fn($r) => $r['mode_paiement']==='Espèces'));

$pageTitle = 'Registre des paiements';
require_once 'includes/header.php';
?>

<div class="wrap-lg">

  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:6px;">
    <div>
      <div class="page-title">💳 Registre des Paiements</div>
      <div class="page-sub"><?= count($rows) ?> enregistrement(s) trouvé(s)</div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="inscription.php" class="btn btn-amber">✍️ Nouvelle inscription</a>
      <a href="<?= getRole()==='tresorier' ? 'dashboard_tresorier.php' : 'dashboard_fondateur.php' ?>" class="btn btn-ghost">← Dashboard</a>
    </div>
  </div>

  <!-- Stats rapides -->
  <div class="stat-row" style="margin-bottom:20px;">
    <div class="statbox">
      <div class="statbox-ico">💰</div>
      <div class="statbox-val"><?= number_format($totalMontant,0,',',' ') ?></div>
      <div class="statbox-lbl">FCFA collectés</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">🏦</div>
      <div class="statbox-val"><?= $nbBank ?></div>
      <div class="statbox-lbl">Paiements bancaires</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">💵</div>
      <div class="statbox-val"><?= $nbCash ?></div>
      <div class="statbox-lbl">Paiements espèces</div>
    </div>
    <?php if ($soldeGlobal !== null): ?>
    <div class="statbox">
      <div class="statbox-ico">⚖️</div>
      <div class="statbox-val" style="color:<?= $soldeGlobal>0 ? '#F87171' : '#4EDB8A' ?>">
        <?= number_format(abs($soldeGlobal),0,',',' ') ?>
      </div>
      <div class="statbox-lbl">FCFA <?= $soldeGlobal>0 ? 'restant dû' : 'surplus' ?></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Filtres -->
  <form method="GET" action="paiements.php">
    <div class="filter-bar">
      <label>🔍</label>
      <input type="text" name="q" placeholder="Nom, prénom, N° reçu…"
             value="<?= clean($filtreSearch) ?>" style="flex:1;min-width:150px;">

      <label>Classe :</label>
      <select name="classe">
        <option value="">Toutes</option>
        <?php foreach ($classesDispos as $cl): ?>
          <option value="<?= clean($cl) ?>" <?= $filtreClasse===$cl ? 'selected' : '' ?>><?= clean($cl) ?></option>
        <?php endforeach; ?>
      </select>

      <label>Mode :</label>
      <select name="mode">
        <option value="">Tous</option>
        <option value="Virement bancaire" <?= $filtreMode==='Virement bancaire' ? 'selected' : '' ?>>🏦 Bancaire</option>
        <option value="Espèces"           <?= $filtreMode==='Espèces'           ? 'selected' : '' ?>>💵 Espèces</option>
      </select>

      <label>Solde :</label>
      <select name="solde">
        <option value="">Tous</option>
        <option value="solde" <?= $filtreSolde==='solde' ? 'selected' : '' ?>>Avec solde restant</option>
      </select>

      <button type="submit" class="btn btn-amber" style="padding:8px 18px;">Filtrer</button>
      <?php if ($filtreClasse || $filtreMode || $filtreSearch || $filtreSolde): ?>
        <a href="paiements.php" class="btn btn-ghost" style="padding:8px 14px;">✕</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Tableau par classe (accordéon) -->
  <?php if (empty($grouped)): ?>
    <div class="empty-box"><span class="empty-ico">💳</span>Aucun paiement trouvé.</div>
  <?php else: ?>
    <?php foreach ($grouped as $classe => $eleves): ?>
      <?php
        $collecteClasse = array_sum(array_column($eleves, 'montant_verse'));
        $duClasse       = array_sum(array_column($eleves, 'frais_total'));
        $resteClasse    = $duClasse > 0 ? $duClasse - $collecteClasse : null;
      ?>
      <div class="classe-block">
        <button type="button" class="classe-toggle" onclick="toggleClasse(this)">
          <div class="ct-left">
            <span class="ct-nom"><?= clean($classe) ?></span>
            <span class="ct-count"><?= count($eleves) ?> élève<?= count($eleves)>1 ? 's' : '' ?></span>
            <span class="ct-total">Collecté : <?= number_format($collecteClasse,0,',',' ') ?> FCFA</span>
            <?php if ($resteClasse !== null && $resteClasse > 0): ?>
              <span style="font-size:.72rem;color:#F87171;">| Reste : <?= number_format($resteClasse,0,',',' ') ?> FCFA</span>
            <?php endif; ?>
          </div>
          <span class="ct-arrow">▼</span>
        </button>

        <div class="classe-table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>N° Reçu</th>
                <th>Élève</th>
                <th>Mode</th>
                <th>Montant versé</th>
                <th>Total dû</th>
                <th>Solde restant</th>
                <th>Date inscription</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($eleves as $i => $e):
                $ft    = (float)$e['frais_total'];
                $mv    = (float)$e['montant_verse'];
                $reste = $ft > 0 ? $ft - $mv : null;
              ?>
                <tr>
                  <td class="td-muted"><?= $i+1 ?></td>
                  <td class="td-amber-l"><?= clean($e['recu_num']) ?></td>
                  <td><strong><?= clean($e['prenom']) . ' ' . clean($e['nom']) ?></strong></td>
                  <td>
                    <span class="badge <?= $e['mode_paiement']==='Virement bancaire' ? 'badge-bank' : 'badge-cash' ?>">
                      <?= $e['mode_paiement']==='Virement bancaire' ? '🏦' : '💵' ?>
                      <?= clean($e['mode_paiement']) ?>
                    </span>
                  </td>
                  <td class="td-amber"><?= fcfa($mv) ?></td>
                  <td class="td-muted"><?= $ft > 0 ? fcfa($ft) : '—' ?></td>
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
            <tfoot>
              <tr style="background:rgba(200,134,26,.06);">
                <td colspan="4" style="text-align:right;font-size:.78rem;color:var(--muted);padding:10px 14px;">
                  Sous-total <?= clean($classe) ?> :
                </td>
                <td class="td-amber" style="font-weight:700;"><?= fcfa($collecteClasse) ?></td>
                <td class="td-muted"><?= $duClasse > 0 ? fcfa($duClasse) : '—' ?></td>
                <td <?= $resteClasse!==null && $resteClasse>0 ? 'class="td-red"' : 'class="td-green"' ?> style="font-weight:700;">
                  <?php if ($resteClasse===null): ?>—
                  <?php elseif ($resteClasse<=0): ?>✅ Soldé
                  <?php else: ?><?= fcfa($resteClasse) ?>
                  <?php endif; ?>
                </td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
