<?php
//  includes/config.php  —  Configuration & fonctions globales
define('DB_HOST',    'localhost');
define('DB_NAME',    'ecole_excellence');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME',  'École Excellence');
define('ANNEE',      '2024-2025');

// ── Connexion PDO singleton ───────────────────────────────────
function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('
                <div style="font-family:sans-serif;background:#1a1a2e;color:#F87171;
                            padding:30px;border-left:4px solid #C0392B;margin:20px;">
                    <b>⚠️ Erreur de connexion à la base de données :</b><br><br>'
                    . htmlspecialchars($e->getMessage()) .
                    '<br><br>Vérifiez le fichier <code>includes/config.php</code>
                    <br>et assurez-vous que la base <b>if0_41435830_ecole_excellence</b>
                    existe bien dans votre panneau InfinityFree.
                </div>
            ');
        }
    }
    return $pdo;
}

// ── Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helpers session ───────────────────────────────────────────
function isLoggedIn(): bool  { return isset($_SESSION['user_id']); }
function getRole(): string   { return $_SESSION['role']  ?? ''; }
function getNom(): string    { return $_SESSION['nom']   ?? ''; }
function getEmail(): string  { return $_SESSION['email'] ?? ''; }

function requireLogin(string $redirect = 'login.php'): void {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

function requireRole(string $role, string $redirect = 'login.php'): void {
    requireLogin($redirect);
    if (getRole() !== $role) {
        header("Location: $redirect");
        exit;
    }
}

// ── Réponse JSON ──────────────────────────────────────────────
function jsonOut(array $data): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ── Nettoyage des entrées ─────────────────────────────────────
function clean(string $v): string {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

// ── Formatage montant FCFA ────────────────────────────────────
function fcfa(float $v): string {
    return number_format($v, 0, ',', ' ') . ' FCFA';
}

// ── Génération numéro de reçu unique ─────────────────────────
function genRecuNum(PDO $pdo): string {
    $n = (int) $pdo->query('SELECT COUNT(*) FROM eleves')->fetchColumn();
    return 'REC-' . str_pad($n + 1, 6, '0', STR_PAD_LEFT);
}

// ── Formatage dates ───────────────────────────────────────────
function fmtDate(?string $d): string {
    if (!$d) return '—';
    return date('d/m/Y', strtotime($d));
}

function fmtDatetime(?string $d): string {
    if (!$d) return '—';
    return date('d/m/Y à H:i', strtotime($d));
}