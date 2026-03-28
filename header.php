<?php
//  includes/header.php  —  En-tête HTML commun
//  Usage : require_once 'includes/header.php';
//  Définir $pageTitle avant l'inclusion

$pageTitle = $pageTitle ?? 'École Excellence';
$unreadCount = 0;
if (isLoggedIn() && getRole() === 'fondateur') {
    $unreadCount = (int)getPDO()->query("SELECT COUNT(*) FROM notifications WHERE lu=0")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> — École Excellence</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="site-header">
  <a class="brand" href="index.php">
    <div class="brand-seal">🎓</div>
    <div>
      <div class="brand-name">Lycee college humanite</div>
      <div class="brand-tagline">Gestion des Inscriptions</div>
    </div>
  </a>

  <nav class="site-nav">
    <?php if (isLoggedIn()): ?>
      <span class="nav-role">
        <?= getRole() === 'fondateur' ? '👑' : '💼' ?>
        <?= clean(getNom()) ?>
      </span>

      <?php if (getRole() === 'fondateur'): ?>
        <a href="dashboard_fondateur.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard_fondateur.php') ? 'active' : '' ?>">Tableau de bord</a>
        <a href="notifications.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'notifications.php') ? 'active' : '' ?>">
          🔔 Notifications
          <?php if ($unreadCount > 0): ?>
            <span class="notif-dot-hdr"><?= $unreadCount ?></span>
          <?php endif; ?>
        </a>
        <a href="liste_eleves.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'liste_eleves.php') ? 'active' : '' ?>">📋 Élèves</a>
      <?php else: ?>
        <a href="dashboard_tresorier.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard_tresorier.php') ? 'active' : '' ?>">Tableau de bord</a>
        <a href="liste_eleves.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'liste_eleves.php') ? 'active' : '' ?>">📋 Élèves</a>
        <a href="paiements.php" class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'paiements.php') ? 'active' : '' ?>">💰 Paiements</a>
      <?php endif; ?>

      <a href="logout.php" class="nav-btn nav-btn-logout">🚪 Déconnexion</a>

    <?php else: ?>
      <a href="inscription.php" class="nav-btn nav-btn-primary">✍️ Inscrire un élève</a>
      <a href="login.php" class="nav-btn nav-btn-ghost">🔐 Connexion</a>
    <?php endif; ?>
  </nav>

  <!-- Menu mobile -->
  <button class="burger" onclick="toggleMenu()" aria-label="Menu">☰</button>
</header>

<!-- Menu mobile déroulant -->
<div class="mobile-menu" id="mobileMenu">
  <?php if (isLoggedIn()): ?>
    <?php if (getRole() === 'fondateur'): ?>
      <a href="dashboard_fondateur.php">🏠 Tableau de bord</a>
      <a href="notifications.php">🔔 Notifications <?= $unreadCount > 0 ? "($unreadCount)" : '' ?></a>
      <a href="liste_eleves.php">📋 Liste des élèves</a>
    <?php else: ?>
      <a href="dashboard_tresorier.php">🏠 Tableau de bord</a>
      <a href="liste_eleves.php">📋 Liste des élèves</a>
      <a href="paiements.php">💰 Paiements</a>
    <?php endif; ?>
    <a href="logout.php">🚪 Déconnexion</a>
  <?php else: ?>
    <a href="index.php">🏠 Accueil</a>
    <a href="inscription.php">✍️ Inscrire un élève</a>
    <a href="login.php">🔐 Connexion</a>
  <?php endif; ?>
</div>

<main class="site-main">
