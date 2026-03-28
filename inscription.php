<?php
//  inscription.php  —  Formulaire d'inscription d'un élève
require_once 'includes/config.php';

$success = false;
$error   = '';
$eleve   = null;
$recuNum = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getPDO();

    // Récupération des champs
    $nom          = trim($_POST['nom']           ?? '');
    $prenom       = trim($_POST['prenom']        ?? '');
    $ddn          = trim($_POST['date_naissance']?? '');
    $lieu         = trim($_POST['lieu_naissance']?? '');
    $sexe         = trim($_POST['sexe']          ?? '');
    $classe       = trim($_POST['classe']        ?? '');
    $ancien       = trim($_POST['ancien_etab']   ?? '');
    $parent       = trim($_POST['nom_parent']    ?? '');
    $tel          = trim($_POST['telephone']     ?? '');
    $adresse      = trim($_POST['adresse']       ?? '');
    $montant      = abs((float)($_POST['montant_verse'] ?? 0));
    $fraisTotal   = abs((float)($_POST['frais_total']   ?? 0));
    $mode         = trim($_POST['mode_paiement'] ?? '');

    // Validation
    $errors = [];
    if (!$nom)    $errors[] = 'Nom';
    if (!$prenom) $errors[] = 'Prénom';
    if (!$ddn || !strtotime($ddn)) $errors[] = 'Date de naissance valide';
    if (!in_array($sexe, ['Masculin','Féminin'])) $errors[] = 'Sexe';
    if (!$classe) $errors[] = 'Classe';
    if (!$parent) $errors[] = 'Nom du parent';
    if (!$tel)    $errors[] = 'Téléphone';
    if ($montant <= 0) $errors[] = 'Montant versé (> 0)';
    if (!in_array($mode, ['Virement bancaire','Espèces'])) $errors[] = 'Mode de paiement';

    if ($errors) {
        $error = 'Champs manquants ou invalides : ' . implode(', ', $errors) . '.';
    } else {
        $recuNum = genRecuNum($pdo);

        // Insertion élève
        $sql = 'INSERT INTO eleves
                (recu_num,nom,prenom,date_naissance,lieu_naissance,sexe,classe,ancien_etab,
                 nom_parent,telephone,adresse,montant_verse,frais_total,mode_paiement)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $pdo->prepare($sql)->execute([
            $recuNum,$nom,$prenom,$ddn,$lieu,$sexe,$classe,$ancien,
            $parent,$tel,$adresse,$montant,$fraisTotal,$mode
        ]);
        $eleveId = (int)$pdo->lastInsertId();

        // Notification fondateur
        $titre    = "Nouvelle inscription : $prenom $nom";
        $ddnFr    = date('d/m/Y', strtotime($ddn));
        $lieuTx   = $lieu ? " à $lieu" : '';
        $soldeTx  = $fraisTotal > 0 ? ' | Solde : ' . fcfa($fraisTotal - $montant) : '';
        $message  = "L'élève $prenom $nom a été inscrit(e) en classe de $classe.\n"
                  . "Sexe : $sexe | Né(e) le : $ddnFr$lieuTx\n"
                  . "Parent/Tuteur : $parent | Tél : $tel\n"
                  . ($adresse ? "Adresse : $adresse\n" : '')
                  . ($ancien  ? "Ancien établissement : $ancien\n" : '')
                  . "Mode de paiement : $mode\n"
                  . "Montant versé : " . fcfa($montant)
                  . ($fraisTotal > 0 ? ' | Total annuel : ' . fcfa($fraisTotal) . $soldeTx : '');

        $pdo->prepare('INSERT INTO notifications (eleve_id,titre,message) VALUES (?,?,?)')->execute([$eleveId,$titre,$message]);

        // Récupérer l'élève pour le reçu
        $eleve   = $pdo->query("SELECT * FROM eleves WHERE id=$eleveId")->fetch();
        $success = true;
    }
}

$classes = ['6ème','5ème','4ème','3ème','2nde',
            '1ère A','1ère C','1ère D',
            'Terminale A','Terminale C','Terminale D'];

$pageTitle = 'Inscription d\'un élève';
require_once 'includes/header.php';
?>

<?php if ($success && $eleve): ?>
<!-- ═══ REÇU ═══════════════════════════════════════════════ -->
<div class="wrap" id="recuZone">

  <div class="alert alert-ok" style="margin-bottom:20px;">
    🎉 <strong>Inscription validée !</strong>
    Le reçu ci-dessous est prêt à imprimer. Le fondateur a reçu une notification.
  </div>

  <div class="receipt" id="recuDoc">
    <div class="rcpt-head">
      <div>
        <div class="rcpt-school">🎓 <?= SITE_NAME ?></div>
        <div class="rcpt-addr">
          Sarh, Moyen chari — République du Tchad<br>
          Tél : +235 XX XX XX XX &nbsp;|&nbsp; B.P. XXXX Sarh
        </div>
      </div>
      <div class="rcpt-num-box">
        <div class="rcpt-num-lbl">N° Reçu</div>
        <div class="rcpt-num-val"><?= htmlspecialchars($eleve['recu_num']) ?></div>
        <div class="rcpt-date-val">
          <?= date('d/m/Y') ?> à <?= date('H:i') ?>
        </div>
      </div>
    </div>

    <div class="rcpt-body">
      <div class="rcpt-title">Reçu de Paiement — Inscription Scolaire <?= ANNEE ?></div>

      <div class="rcpt-grid">
        <div>
          <div class="rf-lbl">Nom complet de l'élève</div>
          <div class="rf-val"><?= clean($eleve['prenom']) . ' ' . clean($eleve['nom']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Classe</div>
          <div class="rf-val"><?= clean($eleve['classe']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Date de naissance</div>
          <div class="rf-val"><?= fmtDate($eleve['date_naissance']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Lieu de naissance</div>
          <div class="rf-val"><?= clean($eleve['lieu_naissance'] ?: '—') ?></div>
        </div>
        <div>
          <div class="rf-lbl">Sexe</div>
          <div class="rf-val"><?= clean($eleve['sexe']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Ancien établissement</div>
          <div class="rf-val"><?= clean($eleve['ancien_etab'] ?: '—') ?></div>
        </div>
        <div>
          <div class="rf-lbl">Parent / Tuteur</div>
          <div class="rf-val"><?= clean($eleve['nom_parent']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Téléphone</div>
          <div class="rf-val"><?= clean($eleve['telephone']) ?></div>
        </div>
        <div>
          <div class="rf-lbl">Adresse</div>
          <div class="rf-val"><?= clean($eleve['adresse'] ?: '—') ?></div>
        </div>
        <div>
          <div class="rf-lbl">Mode de paiement</div>
          <div class="rf-val"><?= clean($eleve['mode_paiement']) ?></div>
        </div>
      </div>

      <?php
        $ft    = (float)$eleve['frais_total'];
        $mv    = (float)$eleve['montant_verse'];
        $reste = $ft > 0 ? $ft - $mv : null;
      ?>
      <div class="rcpt-amt">
        <div>
          <div class="rcpt-amt-lbl">Montant versé ce jour</div>
          <?php if ($reste !== null): ?>
            <div class="rcpt-amt-sub">
              Total annuel : <?= fcfa($ft) ?> &nbsp;|&nbsp;
              Solde : <?= $reste <= 0 ? '✅ Soldé' : fcfa($reste) ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="rcpt-amt-val"><?= fcfa($mv) ?></div>
      </div>

      <div class="rcpt-note">
        Ce reçu atteste uniquement du paiement effectué à la date indiquée.
        Il ne constitue pas une attestation d'inscription définitive avant
        validation complète du dossier par la direction de l'établissement.
        Conservez précieusement ce document.
      </div>
    </div>

    <div class="rcpt-foot">
      <div class="rcpt-sig">
        <strong>Le Trésorier</strong>
        <div class="sig-line">Signature &amp; Cachet</div>
      </div>
      <div class="rcpt-stamp">✓</div>
      <div class="rcpt-sig" style="text-align:right;">
        <strong>La Direction</strong>
        <div class="sig-line">&nbsp;</div>
      </div>
    </div>
  </div><!-- /.receipt -->

  <div class="rcpt-actions">
    <button class="btn btn-outline" onclick="window.print()">🖨️ Imprimer le reçu</button>
    <a href="inscription.php" class="btn btn-amber">✍️ Nouvelle inscription</a>
    <a href="index.php" class="btn btn-ghost">🏠 Accueil</a>
  </div>

</div>

<?php else: ?>
<!-- ═══ FORMULAIRE ═══════════════════════════════════════════ -->
<div class="wrap">
  <div class="card">
    <div class="card-hd">
      <div class="card-title">Inscription d'un Élève</div>
      <div class="card-sub">
        Remplissez tous les champs obligatoires (*).
        Un reçu officiel sera généré à la fin.
      </div>
    </div>
    <div class="card-body">

      <?php if ($error): ?>
        <div class="alert alert-err auto-close">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="inscription.php">

        <!-- Infos élève -->
        <div class="fsec">👤 Informations de l'élève</div>

        <div class="frow">
          <div class="fg">
            <label>Nom *</label>
            <input type="text" name="nom" placeholder="Justin"
                   value="<?= clean($_POST['nom'] ?? '') ?>" required>
          </div>
          <div class="fg">
            <label>Prénom *</label>
            <input type="text" name="prenom" placeholder="Ex : Dieu"
                   value="<?= clean($_POST['prenom'] ?? '') ?>" required>
          </div>
        </div>

        <div class="frow">
          <div class="fg">
            <label>Date de naissance *</label>
            <input type="date" name="date_naissance"
                   value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>" required>
          </div>
          <div class="fg">
            <label>Lieu de naissance</label>
            <input type="text" name="lieu_naissance" placeholder="Ex : Sarh"
                   value="<?= clean($_POST['lieu_naissance'] ?? '') ?>">
          </div>
        </div>

        <div class="frow">
          <div class="fg">
            <label>Sexe *</label>
            <select name="sexe" required>
              <option value="">— Sélectionner —</option>
              <option value="Masculin"  <?= (($_POST['sexe']??'') === 'Masculin')  ? 'selected' : '' ?>>Masculin</option>
              <option value="Féminin"   <?= (($_POST['sexe']??'') === 'Féminin')   ? 'selected' : '' ?>>Féminin</option>
            </select>
          </div>
          <div class="fg">
            <label>Classe *</label>
            <select name="classe" required>
              <option value="">— Sélectionner —</option>
              <optgroup label="Collège">
                <?php foreach (['6ème','5ème','4ème','3ème'] as $c): ?>
                  <option <?= (($_POST['classe']??'') === $c) ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </optgroup>
              <optgroup label="Lycée">
                <?php foreach (['2nde','1ère A','1ère C','1ère D','Terminale A','Terminale C','Terminale D'] as $c): ?>
                  <option <?= (($_POST['classe']??'') === $c) ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </optgroup>
            </select>
          </div>
        </div>

        <div class="fg">
          <label>Ancien établissement</label>
          <input type="text" name="ancien_etab"
                 placeholder="Ex : École Publique de Ngaoundéré"
                 value="<?= clean($_POST['ancien_etab'] ?? '') ?>">
        </div>

        <!-- Parent / Tuteur -->
        <div class="fsec">👪 Parent / Tuteur</div>

        <div class="frow">
          <div class="fg">
            <label>Nom complet *</label>
            <input type="text" name="nom_parent"
                   placeholder="Nom et prénom complets"
                   value="<?= clean($_POST['nom_parent'] ?? '') ?>" required>
          </div>
          <div class="fg">
            <label>Téléphone *</label>
            <input type="tel" name="telephone"
                   placeholder="Ex : 6XX XX XX XX"
                   value="<?= clean($_POST['telephone'] ?? '') ?>" required>
          </div>
        </div>

        <div class="fg">
          <label>Adresse / Quartier</label>
          <input type="text" name="adresse"
                 placeholder="Ex : Quartier kassai, Sarh"
                 value="<?= clean($_POST['adresse'] ?? '') ?>">
        </div>

        <!-- Paiement -->
        <div class="fsec">💰 Frais de scolarité</div>

        <div class="frow">
          <div class="fg">
            <label>Montant versé (FCFA) *</label>
            <input type="number" name="montant_verse" min="0" step="500"
                   placeholder="Ex : 50000"
                   value="<?= htmlspecialchars($_POST['montant_verse'] ?? '') ?>" required>
          </div>
          <div class="fg">
            <label>Frais total annuel (FCFA)</label>
            <input type="number" name="frais_total" min="0" step="500"
                   placeholder="Ex : 150000"
                   value="<?= htmlspecialchars($_POST['frais_total'] ?? '') ?>">
          </div>
        </div>

        <label style="font-size:.78rem;color:var(--muted);display:block;margin-bottom:10px;font-weight:500;">
          Mode de paiement *
        </label>
        <!-- Champ caché synchronisé avec les cartes -->
        <input type="hidden" name="mode_paiement" id="mode_paiement"
               value="<?= clean($_POST['mode_paiement'] ?? '') ?>">

        <div class="pay-grid">
          <div class="paycard <?= (($_POST['mode_paiement']??'') === 'Virement bancaire') ? 'sel' : '' ?>"
               onclick="pickPay('Virement bancaire', this)">
            <div class="pay-icon">🏦</div>
            <div class="pay-name">Compte Bancaire</div>
            <div class="pay-desc">Virement ou chèque certifié</div>
          </div>
          <div class="paycard <?= (($_POST['mode_paiement']??'') === 'Espèces') ? 'sel' : '' ?>"
               onclick="pickPay('Espèces', this)">
            <div class="pay-icon">💵</div>
            <div class="pay-name">Espèces</div>
            <div class="pay-desc">Paiement direct au bureau</div>
          </div>
        </div>

        <button type="submit" class="btn btn-amber btn-full" style="margin-top:4px;">
          ✅ Valider l'inscription et générer le reçu
        </button>

      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
