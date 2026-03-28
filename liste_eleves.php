<?php
require_once 'includes/config.php';
requireLogin();

$pdo = getPDO();

// ── Filtre classe ─────────────────────────────────────────────
$filtreClasse = trim($_GET['classe'] ?? '');
$filtreSearch = trim($_GET['q']      ?? '');

// Récupérer toutes les classes disponibles
$classesDispos = $pdo->query("SELECT DISTINCT classe FROM eleves ORDER BY classe")->fetchAll(PDO::FETCH_COLUMN);

// Requête principale
$sql    = 'SELECT * FROM eleves WHERE 1=1';
$params = [];

if ($filtreClasse) {
    $sql .= ' AND classe = ?'; $params[] = $filtreClasse;
}
if ($filtreSearch) {
    $sql .= ' AND (nom LIKE ? OR prenom LIKE ? OR nom_parent LIKE ? OR telephone LIKE ?)';
    $s    = '%' . $filtreSearch . '%';
    $params = array_merge($params, [$s,$s,$s,$s]);
}
$sql .= ' ORDER BY classe, nom, prenom';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Grouper par classe
$grouped = [];
foreach ($rows as $r) $grouped[$r['classe']][] = $r;

// Statistiques
$totalEleves = count($rows);
$totalFcfa   = array_sum(array_column($rows, 'montant_verse'));

$pageTitle = 'Liste des élèves';
require_once 'includes/header.php';
?>

<div class="wrap-lg">

  <!-- En-tête -->
  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:6px;">
    <div>
      <div class="page-title">📋 Liste des Élèves</div>
      <div class="page-sub">
        <?= $totalEleves ?> élève<?= $totalEleves > 1 ? 's' : '' ?> trouvé<?= $totalEleves > 1 ? 's' : '' ?>
        <?= $filtreClasse ? " — Classe : <strong>$filtreClasse</strong>" : '' ?>
        <?= $filtreSearch ? " — Recherche : <strong>" . clean($filtreSearch) . "</strong>" : '' ?>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="inscription.php" class="btn btn-amber">✍️ Nouvelle inscription</a>
      <?php if (getRole() === 'fondateur'): ?>
        <a href="dashboard_fondateur.php" class="btn btn-ghost">← Tableau de bord</a>
      <?php else: ?>
        <a href="dashboard_tresorier.php" class="btn btn-ghost">← Tableau de bord</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Statistiques rapides -->
  <div class="stat-row" style="margin-bottom:20px;">
    <div class="statbox">
      <div class="statbox-ico">🎓</div>
      <div class="statbox-val"><?= $totalEleves ?></div>
      <div class="statbox-lbl">Élèves affichés</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">🏫</div>
      <div class="statbox-val"><?= count($grouped) ?></div>
      <div class="statbox-lbl">Classes</div>
    </div>
    <div class="statbox">
      <div class="statbox-ico">💰</div>
      <div class="statbox-val"><?= number_format($totalFcfa,0,',',' ') ?></div>
      <div class="statbox-lbl">FCFA collectés</div>
    </div>
  </div>

  <!-- Barre de filtres -->
  <form method="GET" action="liste_eleves.php">
    <div class="filter-bar">
      <label>🔍 Rechercher :</label>
      <input type="text" name="q" placeholder="Nom, prénom, parent, téléphone…"
             value="<?= clean($filtreSearch) ?>" style="flex:1;min-width:180px;">

      <label>Classe :</label>
      <select name="classe">
        <option value="">Toutes les classes</option>
        <?php foreach ($classesDispos as $cl): ?>
          <option value="<?= clean($cl) ?>" <?= $filtreClasse === $cl ? 'selected' : '' ?>>
            <?= clean($cl) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn btn-amber" style="padding:8px 18px;">Filtrer</button>
      <?php if ($filtreClasse || $filtreSearch): ?>
        <a href="liste_eleves.php" class="btn btn-ghost" style="padding:8px 14px;">✕ Réinitialiser</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Liste par classe (accordéon) -->
  <?php if (empty($grouped)): ?>
    <div class="empty-box">
      <span class="empty-ico">🎓</span>
      Aucun élève trouvé pour ces critères.
      <br><a href="inscription.php" style="color:var(--amber);text-decoration:underline;margin-top:8px;display:inline-block;">
        → Inscrire le premier élève
      </a>
    </div>
  <?php else: ?>
    <?php foreach ($grouped as $classe => $eleves): ?>
      <?php
        $nbClasse    = count($eleves);
        $totalClasse = array_sum(array_column($eleves, 'montant_verse'));
      ?>
      <div class="classe-block">
        <button type="button" class="classe-toggle" onclick="toggleClasse(this)">
          <div class="ct-left">
            <span class="ct-nom"><?= clean($classe) ?></span>
            <span class="ct-count"><?= $nbClasse ?> élève<?= $nbClasse > 1 ? 's' : '' ?></span>
            <span class="ct-total">— <?= number_format($totalClasse,0,',',' ') ?> FCFA</span>
          </div>
          <span class="ct-arrow">▼</span>
        </button>

        <div class="classe-table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>N° Reçu</th>
                <th>Nom complet</th>
                <th>Sexe</th>
                <th>Date naiss.</th>
                <th>Lieu naiss.</th>
                <th>Parent / Tuteur</th>
                <th>Téléphone</th>
                <th>Adresse</th>
                <th>Paiement</th>
                <th>Montant versé</th>
                <?php if (getRole() === 'tresorier'): ?>
                  <th>Total dû</th>
                  <th>Solde</th>
                <?php endif; ?>
                <th>Date inscription</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($eleves as $i => $e): ?>
                <?php
                  $ft    = (float)$e['frais_total'];
                  $mv    = (float)$e['montant_verse'];
                  $reste = $ft > 0 ? $ft - $mv : null;
                ?>
                <tr>
                  <td class="td-muted"><?= $i + 1 ?></td>
                  <td class="td-amber-l"><?= clean($e['recu_num']) ?></td>
                  <td><strong><?= clean($e['prenom']) . ' ' . clean($e['nom']) ?></strong></td>
                  <td class="td-muted"><?= clean($e['sexe']) ?></td>
                  <td class="td-muted"><?= fmtDate($e['date_naissance']) ?></td>
                  <td class="td-muted"><?= clean($e['lieu_naissance'] ?: '—') ?></td>
                  <td><?= clean($e['nom_parent']) ?></td>
                  <td><?= clean($e['telephone']) ?></td>
                  <td class="td-muted"><?= clean($e['adresse'] ?: '—') ?></td>
                  <td>
                    <span class="badge <?= $e['mode_paiement'] === 'Virement bancaire' ? 'badge-bank' : 'badge-cash' ?>">
                      <?= $e['mode_paiement'] === 'Virement bancaire' ? '🏦' : '💵' ?>
                      <?= clean($e['mode_paiement']) ?>
                    </span>
                  </td>
                  <td class="td-amber"><?= fcfa($mv) ?></td>
                  <?php if (getRole() === 'tresorier'): ?>
                    <td class="td-muted"><?= $ft > 0 ? fcfa($ft) : '—' ?></td>
                    <td>
                      <?php if ($reste === null): ?>
                        <span class="td-muted">—</span>
                      <?php elseif ($reste <= 0): ?>
                        <span class="td-green">✅ Soldé</span>
                      <?php else: ?>
                        <span class="td-red"><?= fcfa($reste) ?></span>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                  <td class="td-muted"><?= fmtDatetime($e['inscrit_le']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr style="background:rgba(200,134,26,.06);">
                <td colspan="<?= getRole() === 'tresorier' ? 10 : 10 ?>"
                    style="text-align:right;font-size:.78rem;color:var(--muted);padding:10px 14px;">
                  Sous-total <?= clean($classe) ?> :
                </td>
                <td class="td-amber" style="font-weight:700;"><?= fcfa($totalClasse) ?></td>
                <?php if (getRole() === 'tresorier'): ?>
                  <td colspan="2"></td>
                <?php endif; ?>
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
