-- Registro dos modulos liberados para esta igreja (ex.: Escola Dominical)
CREATE TABLE IF NOT EXISTS tb_ez_modulo (
  mod_chave VARCHAR(40) NOT NULL PRIMARY KEY,
  mod_nome VARCHAR(80) NOT NULL,
  mod_ativo TINYINT(1) NOT NULL DEFAULT 0,
  mod_quando DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO tb_ez_modulo (mod_chave, mod_nome, mod_ativo) VALUES
('ebd', 'Escola Dominical', 0),
('obra', 'Caixa da Construção', 1),
('whatsapp', 'Avisos pelo WhatsApp', 1)
