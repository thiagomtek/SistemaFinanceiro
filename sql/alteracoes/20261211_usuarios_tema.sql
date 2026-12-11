-- Preferencia de tema da interface por usuario (Automatico, Claro ou Escuro).
-- Compativel com MariaDB 10.5 e idempotente para multiplas execucoes.

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS tema VARCHAR(6) NOT NULL DEFAULT 'auto' COMMENT 'auto | claro | escuro' AFTER aprovado_em;
