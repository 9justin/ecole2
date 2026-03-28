<?php
//  login.php  —  Page de connexion (Trésorier & Fondateur)
require_once 'includes/config.php';

// Déjà connecté → rediriger vers le bon dashboard
if (isLoggedIn()) {
    header('Location: ' . (getRole() === 'fondateur' ? 'dashboard_fondateur.php' : 'dashboard_tresorier.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['pass']  ?? '');
    $role  = trim($_POST['role']  ?? 'tresorier');

    if (!$email || !$pass) {
        $error = 'Veuillez renseigner votre email et votre mot de passe.';
    } else {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE email = ? AND role = ? LIMIT 1');
        $stmt->execute([$email, $role]);
        $user = $stmt->fetch();

        if ($user && $user['mot_passe'] === $pass) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            session_regenerate_id(true);
            header('Location: ' . ($user['role'] === 'fondateur' ? 'dashboard_fondateur.php' : 'dashboard_tresorier.php'));
            exit;
        } else {
            $error = 'Email ou mot de passe incorrect. Vérifiez le rôle sélectionné.';
        }
    }
}

$activeRole = $_POST['role'] ?? 'tresorier';
$pageTitle  = 'Connexion';
require_once 'includes/header.php';
?>

<div class="login-wrap">
  <div class="login-card">

    <!-- Onglets rôles -->
    <div class="rtabs">
      <button
        type="button"
        class="rtab <?= $activeRole === 'tresorier' ? 'on' : '' ?>"
        onclick="switchTab('tresorier', this)">
        💼 Trésorier
      </button>
      <button
        type="button"
        class="rtab <?= $activeRole === 'fondateur' ? 'on' : '' ?>"
        onclick="switchTab('fondateur', this)">
        👑 Fondateur
      </button>
    </div>

    <div class="login-body">
      <div class="card-title" style="margin-bottom:4px;">Espace Administration</div>
      <div class="card-sub" style="margin-bottom:22px;">
        Accès réservé au personnel autorisé.
      </div>

      <?php if ($error): ?>
        <div class="alert alert-err auto-close">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <!-- Champ rôle caché (synchronisé par JS) -->
        <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($activeRole) ?>">

        <div class="fg">
          <label for="email">Adresse e-mail</label>
          <input
            type="email" id="email" name="email"
            placeholder="votre@email.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            autocomplete="email" required>
        </div>

        <div class="fg">
          <label for="pass">Mot de passe</label>
          <input
            type="password" id="pass" name="pass"
            placeholder="••••••••"
            autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-amber btn-full" style="margin-top:8px;">
          🔐 Se connecter
        </button>
      </form>

      <div style="text-align:center;margin-top:18px;font-size:.78rem;color:var(--muted);">
        <a href="index.php" style="color:var(--muted);text-decoration:underline;">
          ← Retour à l'accueil
        </a>
      </div>
    </div>

  </div>
</div>

<script>
function switchTab(role, btn) {
  // Mettre à jour l'onglet actif
  document.querySelectorAll('.rtab').forEach(t => t.classList.remove('on'));
  btn.classList.add('on');
  // Mettre à jour le champ caché
  document.getElementById('roleInput').value = role;
  // Pré-remplir l'email selon le rôle (aide visuelle)
  const emailInput = document.getElementById('email');
  if (!emailInput.value) {
    emailInput.placeholder = role === 'fondateur'
      ? 'mbaindigssemdieudonne@gmail.com'
      : 'dieudonne@gmail.com';
  }
}
</script>

<?php require_once 'includes/footer.php'; ?>
