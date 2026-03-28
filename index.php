<?php

require_once 'includes/config.php';

// Stats publiques
$pdo   = getPDO();
$total = (int)$pdo->query('SELECT COUNT(*) FROM eleves')->fetchColumn();
$fcfaT = (float)$pdo->query('SELECT COALESCE(SUM(montant_verse),0) FROM eleves')->fetchColumn();
$nbClasses = (int)$pdo->query('SELECT COUNT(DISTINCT classe) FROM eleves')->fetchColumn();

$pageTitle = 'Accueil';
require_once 'includes/header.php';
?>

<div class="hero">
  <div class="hero-inner">
    <h1 class="hero-h">
      Portail officiel<br>d'inscription<br>
    </h1>
    <p class="hero-p">
     Gérez vos inscriptions scolaires simplement avec Lycee college Humanite
    </p>
    <div class="hero-btns">
      <a href="login.php"class="btn-big btn-big-outline">🔐 Administration</a>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
