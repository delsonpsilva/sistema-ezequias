-- Dados iniciais do modulo Escola Dominical. Aplicados na ativacao do modulo.
-- Nada aqui tem nome de igreja: os marcadores sao trocados na instalacao.

INSERT IGNORE INTO congregacoes (id, nome_congregacao, cidade, tipo) VALUES
(1, 'Templo Sede', '@@CIDADE@@', 'SEDE');

INSERT IGNORE INTO classes (id, nome_classe, congregacao_id) VALUES
(1, 'Berçário', 1),
(2, 'Maternal', 1),
(3, 'Jardim de Infância', 1),
(4, 'Primários', 1),
(5, 'Juniores', 1),
(6, 'Adolescentes', 1),
(7, 'Jovens', 1),
(8, 'Adultos', 1),
(9, 'Discipulado', 1);

INSERT IGNORE INTO sistema_config (parametro, valor) VALUES
('chamada_aberta', 'SIM'),
('ebd_hora_inicio', '09:00'),
('cert_cidade', '@@CIDADE@@'),
('cert_assinatura1', 'Superintendência da Escola Dominical'),
('cert_assinatura2', 'Pastor Presidente');
