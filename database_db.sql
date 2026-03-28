-- ================================================================
--  ÉCOLE EXCELLENCE — Base de données complète
--  mysql -u root -p < database.sql
--  OU importer via phpMyAdmin
-- ================================================================

CREATE DATABASE IF NOT EXISTS ecole_excellence
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE ecole_excellence;

-- ── utilisateurs ──────────────────────────────────────────────
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS eleves;
DROP TABLE IF EXISTS utilisateurs;

CREATE TABLE utilisateurs (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom       VARCHAR(150) NOT NULL,
  email     VARCHAR(180) NOT NULL UNIQUE,
  mot_passe VARCHAR(255) NOT NULL,
  role      ENUM('fondateur','tresorier') NOT NULL,
  cree_le   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO utilisateurs (nom, email, mot_passe, role) VALUES
('MBAINDIGS SEM DIEUDONNE', 'mbaindigssemdieudonne@gmail.com', 'inconnue', 'fondateur'),
('DIEUDONNE',               'dieudonne@gmail.com',             '123456',   'tresorier');

-- ── eleves ────────────────────────────────────────────────────
CREATE TABLE eleves (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recu_num       VARCHAR(25) NOT NULL UNIQUE,
  nom            VARCHAR(120) NOT NULL,
  prenom         VARCHAR(120) NOT NULL,
  date_naissance DATE NOT NULL,
  lieu_naissance VARCHAR(180),
  sexe           ENUM('Masculin','Féminin') NOT NULL,
  classe         VARCHAR(40) NOT NULL,
  ancien_etab    VARCHAR(250),
  nom_parent     VARCHAR(180) NOT NULL,
  telephone      VARCHAR(35) NOT NULL,
  adresse        VARCHAR(300),
  montant_verse  DECIMAL(14,2) NOT NULL DEFAULT 0,
  frais_total    DECIMAL(14,2) NOT NULL DEFAULT 0,
  mode_paiement  ENUM('Virement bancaire','Espèces') NOT NULL,
  inscrit_le     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── notifications ─────────────────────────────────────────────
CREATE TABLE notifications (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  eleve_id  INT UNSIGNED NOT NULL,
  titre     VARCHAR(300) NOT NULL,
  message   TEXT NOT NULL,
  lu        TINYINT(1) NOT NULL DEFAULT 0,
  cree_le   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (eleve_id) REFERENCES eleves(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_classe  ON eleves(classe);
CREATE INDEX idx_notif   ON notifications(lu, cree_le);
