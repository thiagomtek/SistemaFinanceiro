-- Extrato (06/12/2026): tabela para indexar todos os hashes importados por perfil (pares entre arquivos e operacoes sem lancamento).
-- Pode rodar mais de uma vez sem erro (MariaDB 10.5). Faca backup do banco antes (ver ALTERACOES_DE_BANCO.md).
CREATE TABLE IF NOT EXISTS extrato_hashes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  perfil_id INT UNSIGNED NOT NULL,
  hash_unico VARCHAR(64) NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_extrato_hash (perfil_id, hash_unico),
  CONSTRAINT fk_extrato_hash_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
