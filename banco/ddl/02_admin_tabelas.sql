-- ============================================================================
-- INDUSTRADE - PAINEL ADMINISTRATIVO (MySQL 8 / MariaDB 10.2+)
-- Execute DEPOIS do Industrade.sql.
--
-- Há dois jeitos de criar o primeiro administrador:
--   A) Mais fácil (computador local): rode só as duas tabelas abaixo (ou nem
--      isso) e abra http://localhost/<pasta-do-site>/admin/instalar.php.
--      Depois APAGUE o arquivo admin/instalar.php.
--   B) Servidor online: rode as tabelas e o INSERT do final deste arquivo.
-- ============================================================================

USE industrade;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS ADMINISTRADOR (
    id_admin       INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    senha          VARCHAR(255) NOT NULL,           -- hash gerado por password_hash()
    criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acesso  DATETIME NULL,
    CONSTRAINT uq_admin_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Controle de tentativas de login (bloqueia o IP após 5 erros em 15 minutos)
CREATE TABLE IF NOT EXISTS ADMIN_TENTATIVA (
    id_tentativa  INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ip            VARCHAR(45)  NOT NULL,
    email         VARCHAR(150) NULL,
    criado_em     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_tentativa_ip (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

