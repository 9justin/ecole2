<?php
//  includes/footer.php  —  Pied de page HTML commun
?>
</main><!-- /.site-main -->

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <span>🎓</span>
      <span><strong>Lycee college Humanite</strong></span>
    </div>
    <div class="footer-links">
      <a href="index.php">Accueil</a>
      <a href="inscription.php">Inscription</a>
      <?php if (isLoggedIn()): ?>
        <a href="liste_eleves.php">Élèves</a>
        <a href="logout.php">Déconnexion</a>
      <?php else: ?>
        <a href="login.php">Administration</a>
      <?php endif; ?>
    </div>
    <div class="footer-copy">
      N'Djamena, Tchad;
      Trésorier : dieudonne@gmail.com
    </div>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
