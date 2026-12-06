-- Cor e icone customizaveis nas contas + favoritos de descricao de lancamentos.
-- Compativel com MariaDB 10.5 e idempotente para multiplas execucoes.

ALTER TABLE contas ADD COLUMN IF NOT EXISTS cor CHAR(7) NOT NULL DEFAULT '#2563eb' AFTER ativa;
ALTER TABLE contas ADD COLUMN IF NOT EXISTS icone VARCHAR(40) NOT NULL DEFAULT 'fa-university' AFTER cor;

CREATE TABLE IF NOT EXISTS descricoes_favoritas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  perfil_id INT UNSIGNED NOT NULL,
  tipo ENUM('receita','despesa','transferencia') NOT NULL DEFAULT 'despesa',
  descricao VARCHAR(160) NOT NULL,
  categoria_id INT UNSIGNED NULL,
  conta_id INT UNSIGNED NULL,
  valor DECIMAL(14,2) NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav_desc (perfil_id, tipo, descricao),
  CONSTRAINT fk_fav_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_cat FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
  CONSTRAINT fk_fav_conta FOREIGN KEY (conta_id) REFERENCES contas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
