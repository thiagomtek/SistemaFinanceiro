-- Indices de relacao em lancamentos (investimento_id, fatura_id, importacao_id) sempre filtrados por perfil.
-- Pode rodar mais de uma vez (MariaDB 10.5: CREATE INDEX IF NOT EXISTS). Faca o backup do banco antes (ver ALTERACOES_DE_BANCO.md).
CREATE INDEX IF NOT EXISTS ix_lanc_investimento ON lancamentos (perfil_id, investimento_id);
CREATE INDEX IF NOT EXISTS ix_lanc_fatura_id ON lancamentos (perfil_id, fatura_id);
CREATE INDEX IF NOT EXISTS ix_lanc_importacao ON lancamentos (perfil_id, importacao_id);
