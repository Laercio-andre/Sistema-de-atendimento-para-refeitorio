-- ============================================================
--  Sistema de Atendimento de Fila do Refeitório
--  Base de Dados MySQL — Schema Completo
-- ============================================================

CREATE DATABASE IF NOT EXISTS refeitorio_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE refeitorio_db;

-- ------------------------------------------------------------
-- Tabela de utilizadores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120)        NOT NULL,
    email       VARCHAR(191)        NOT NULL UNIQUE,
    password    VARCHAR(255)        NOT NULL,
    role        ENUM('admin','operator','cashier','user') NOT NULL DEFAULT 'user',
    lang        VARCHAR(5)          NOT NULL DEFAULT 'pt',
    theme       ENUM('light','dark') NOT NULL DEFAULT 'light',
    is_active   TINYINT(1)          NOT NULL DEFAULT 1,
    reset_token VARCHAR(100)        DEFAULT NULL,
    reset_expires DATETIME          DEFAULT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabela de sessões / tokens JWT
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sessions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED        NOT NULL,
    token       VARCHAR(512)        NOT NULL,
    ip_address  VARCHAR(45)         DEFAULT NULL,
    user_agent  VARCHAR(300)        DEFAULT NULL,
    expires_at  DATETIME            NOT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabela de filas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS queues (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    prefix      CHAR(3)             NOT NULL DEFAULT 'A',
    status      ENUM('open','paused','closed') NOT NULL DEFAULT 'closed',
    created_by  INT UNSIGNED        NOT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_queues_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabela de senhas/tickets
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue_id    INT UNSIGNED        NOT NULL,
    number      INT UNSIGNED        NOT NULL,
    code        VARCHAR(10)         NOT NULL,      -- ex: A001
    status      ENUM('waiting','called','served','skipped') NOT NULL DEFAULT 'waiting',
    priority    TINYINT(1)          NOT NULL DEFAULT 0,
    called_at   DATETIME            DEFAULT NULL,
    served_at   DATETIME            DEFAULT NULL,
    served_by   INT UNSIGNED        DEFAULT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tickets_queue  FOREIGN KEY (queue_id)  REFERENCES queues(id) ON DELETE CASCADE,
    CONSTRAINT fk_tickets_server FOREIGN KEY (served_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Log de auditoria
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED        DEFAULT NULL,
    action      VARCHAR(100)        NOT NULL,
    entity      VARCHAR(60)         DEFAULT NULL,
    entity_id   INT UNSIGNED        DEFAULT NULL,
    details     JSON                DEFAULT NULL,
    ip_address  VARCHAR(45)         DEFAULT NULL,
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Configurações globais
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    key_name    VARCHAR(80)         NOT NULL UNIQUE,
    value       TEXT                DEFAULT NULL,
    updated_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Dados iniciais
-- ------------------------------------------------------------
-- Admin padrão (senha: Admin@1234 — alterar após o primeiro login)
INSERT INTO users (name, email, password, role) VALUES
('Administrador', 'admin@refeitorio.local',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uUsWuM5km', -- bcrypt de "Admin@1234"
 'admin');

INSERT INTO settings (key_name, value) VALUES
('app_name',         'Sistema de Fila — Refeitório'),
('default_lang',     'pt'),
('ticket_reset_hour','06:00'),
('max_per_queue',    '500'),
('smtp_host',        ''),
('smtp_port',        '587'),
('smtp_user',        ''),
('smtp_pass',        '');
