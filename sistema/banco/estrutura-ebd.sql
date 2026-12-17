-- Estrutura do modulo Escola Dominical (EBD) do Sistema Ezequias.
-- Criada quando a igreja ativa o modulo. Nenhuma destas tabelas usa o prefixo tb_,
-- por isso convivem no mesmo banco com as tabelas do sistema da igreja.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- alunos
CREATE TABLE IF NOT EXISTS `alunos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) DEFAULT NULL,
  `nome_aluno` varchar(100) NOT NULL,
  `status` enum('ATIVO','INATIVO') DEFAULT 'ATIVO',
  `congregacao_id` int(11) DEFAULT 1,
  `sexo` enum('M','F','NAO_INFORMADO') DEFAULT 'NAO_INFORMADO',
  `data_nascimento` date DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `endereco` varchar(180) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `batizado` tinyint(1) NOT NULL DEFAULT 0,
  `membro` tinyint(1) NOT NULL DEFAULT 0,
  `novo_convertido` tinyint(1) NOT NULL DEFAULT 0,
  `data_conversao` date DEFAULT NULL,
  `data_batismo` date DEFAULT NULL,
  `observacoes_secretaria` text DEFAULT NULL,
  `codigo_ebd` varchar(40) DEFAULT NULL,
  `whatsapp_optin` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_contato_whatsapp` datetime DEFAULT NULL,
  `risco_evasao` enum('baixo','medio','alto','critico') NOT NULL DEFAULT 'baixo',
  `id_membro` int(11) DEFAULT NULL,
  `vinculo` varchar(12) DEFAULT NULL,
  `qr_token` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_alunos_qr` (`qr_token`),
  KEY `ix_alunos_membro` (`id_membro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- classes
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_classe` varchar(50) NOT NULL,
  `congregacao_id` int(11) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- congregacoes
CREATE TABLE IF NOT EXISTS `congregacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_congregacao` varchar(100) NOT NULL,
  `dirigente` varchar(100) DEFAULT NULL,
  `coordenador` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `tipo` enum('SEDE','CONGREGACAO') DEFAULT 'CONGREGACAO',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_admin_logs
CREATE TABLE IF NOT EXISTS `ebd_admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `congregacao_id` int(11) DEFAULT NULL,
  `modulo` varchar(80) DEFAULT NULL,
  `acao` varchar(100) NOT NULL,
  `detalhes` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_alertas_evasao
CREATE TABLE IF NOT EXISTS `ebd_alertas_evasao` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `classe_id` int(11) DEFAULT NULL,
  `nivel` enum('ATENCAO','RISCO','EVASAO') NOT NULL DEFAULT 'ATENCAO',
  `domingos_ausente` int(11) NOT NULL DEFAULT 0,
  `ultima_presenca` date DEFAULT NULL,
  `status` enum('ABERTO','RESOLVIDO') NOT NULL DEFAULT 'ABERTO',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_alerta_aberto` (`aluno_id`,`status`),
  KEY `classe_id` (`classe_id`),
  KEY `nivel` (`nivel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_aulas_especiais
CREATE TABLE IF NOT EXISTS `ebd_aulas_especiais` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `congregacao_id` int(11) NOT NULL DEFAULT 0,
  `data_aula` date NOT NULL,
  `hora_inicio` time NOT NULL DEFAULT '09:00:00',
  `descricao` varchar(150) DEFAULT NULL,
  `criado_por` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_aula_especial` (`congregacao_id`,`data_aula`),
  KEY `idx_aula_especial_data` (`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_chamada_drafts
CREATE TABLE IF NOT EXISTS `ebd_chamada_drafts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `payload_json` longtext DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_draft` (`usuario_id`,`classe_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_chamada_finalizadas
CREATE TABLE IF NOT EXISTS `ebd_chamada_finalizadas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `observacao` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_finalizada` (`classe_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_chamada_logs
CREATE TABLE IF NOT EXISTS `ebd_chamada_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `aluno_id` int(11) DEFAULT 0,
  `acao` varchar(80) NOT NULL,
  `payload` longtext DEFAULT NULL,
  `ip` varchar(60) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_classe_data` (`classe_id`,`data_aula`),
  KEY `idx_usuario` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_escala_professores
CREATE TABLE IF NOT EXISTS `ebd_escala_professores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `professor_nome` varchar(100) NOT NULL,
  `definido_por` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_escala` (`classe_id`,`data_aula`),
  KEY `idx_escala_data` (`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_familia_membros
CREATE TABLE IF NOT EXISTS `ebd_familia_membros` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `familia_id` int(11) NOT NULL,
  `aluno_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_membro_aluno` (`aluno_id`),
  KEY `idx_membro_familia` (`familia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_familias
CREATE TABLE IF NOT EXISTS `ebd_familias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_familia` varchar(80) NOT NULL,
  `congregacao_id` int(11) NOT NULL DEFAULT 1,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fam_cong` (`congregacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_financeiro_movimentos
CREATE TABLE IF NOT EXISTS `ebd_financeiro_movimentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `congregacao_id` int(11) NOT NULL DEFAULT 1,
  `data_movimento` date NOT NULL,
  `tipo` enum('ENTRADA','SAIDA') NOT NULL DEFAULT 'ENTRADA',
  `categoria` varchar(80) DEFAULT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT 0.00,
  `usuario_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cong_data` (`congregacao_id`,`data_movimento`),
  KEY `idx_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_followup_pastoral
CREATE TABLE IF NOT EXISTS `ebd_followup_pastoral` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `data_contato` date DEFAULT NULL,
  `tipo_contato` varchar(80) DEFAULT NULL,
  `situacao` varchar(80) DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `aluno_id` (`aluno_id`),
  KEY `data_contato` (`data_contato`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_historico_aluno
CREATE TABLE IF NOT EXISTS `ebd_historico_aluno` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `tipo` varchar(60) NOT NULL DEFAULT 'ANOTACAO',
  `titulo` varchar(150) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `aluno_id` (`aluno_id`),
  KEY `tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_licoes
CREATE TABLE IF NOT EXISTS `ebd_licoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL DEFAULT 0,
  `data_aula` date NOT NULL,
  `numero` tinyint(4) DEFAULT NULL,
  `titulo` varchar(200) NOT NULL,
  `texto_aureo` varchar(500) DEFAULT NULL,
  `verdade_pratica` varchar(500) DEFAULT NULL,
  `leitura` varchar(200) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_licao` (`classe_id`,`data_aula`),
  KEY `idx_licao_data` (`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_licoes_tema
CREATE TABLE IF NOT EXISTS `ebd_licoes_tema` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ano` smallint(6) NOT NULL,
  `trimestre` tinyint(4) NOT NULL,
  `classe_id` int(11) NOT NULL DEFAULT 0,
  `tema` varchar(200) DEFAULT NULL,
  `comentarista` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tema` (`ano`,`trimestre`,`classe_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_lixeira
CREATE TABLE IF NOT EXISTS `ebd_lixeira` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(30) NOT NULL DEFAULT 'CHAMADA',
  `classe_id` int(11) DEFAULT NULL,
  `data_aula` date DEFAULT NULL,
  `resumo` varchar(255) DEFAULT NULL,
  `dados` longtext DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `restaurado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lx_classe_data` (`classe_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_login_tentativas
CREATE TABLE IF NOT EXISTS `ebd_login_tentativas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `usuario` varchar(60) NOT NULL DEFAULT '',
  `sucesso` tinyint(1) NOT NULL DEFAULT 0,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lt_ip` (`ip`,`criado_em`),
  KEY `idx_lt_usuario` (`usuario`,`criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_modulos_instalados
CREATE TABLE IF NOT EXISTS `ebd_modulos_instalados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pacote` varchar(100) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `instalado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_ofertas_lancadas
CREATE TABLE IF NOT EXISTS `ebd_ofertas_lancadas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `valor` decimal(10,2) NOT NULL DEFAULT 0.00,
  `usuario_id` int(11) DEFAULT NULL,
  `lancado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_oferta_lancada` (`classe_id`,`data_aula`),
  KEY `idx_oferta_data` (`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_permissoes_congregacao
CREATE TABLE IF NOT EXISTS `ebd_permissoes_congregacao` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `congregacao_id` int(11) NOT NULL,
  `pode_alunos` tinyint(1) NOT NULL DEFAULT 1,
  `pode_chamada` tinyint(1) NOT NULL DEFAULT 1,
  `pode_relatorios` tinyint(1) NOT NULL DEFAULT 1,
  `pode_financeiro` tinyint(1) NOT NULL DEFAULT 0,
  `pode_travas` tinyint(1) NOT NULL DEFAULT 0,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_cong` (`usuario_id`,`congregacao_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_responsaveis
CREATE TABLE IF NOT EXISTS `ebd_responsaveis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `nome_mae` varchar(150) DEFAULT NULL,
  `nome_pai` varchar(150) DEFAULT NULL,
  `responsavel_legal` varchar(150) DEFAULT NULL,
  `telefone_responsavel` varchar(30) DEFAULT NULL,
  `whatsapp_responsavel` varchar(30) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `aluno_id` (`aluno_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_revistas_alunos
CREATE TABLE IF NOT EXISTS `ebd_revistas_alunos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `ano` smallint(6) NOT NULL,
  `trimestre` tinyint(4) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `entregue` tinyint(1) NOT NULL DEFAULT 0,
  `entregue_em` datetime DEFAULT NULL,
  `pago` tinyint(1) NOT NULL DEFAULT 0,
  `valor_pago` decimal(8,2) NOT NULL DEFAULT 0.00,
  `pago_em` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rev_aluno` (`aluno_id`,`ano`,`trimestre`),
  KEY `idx_rev_classe` (`classe_id`,`ano`,`trimestre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_revistas_pedidos
CREATE TABLE IF NOT EXISTS `ebd_revistas_pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ano` smallint(6) NOT NULL,
  `trimestre` tinyint(4) NOT NULL,
  `classe_id` int(11) NOT NULL,
  `qtd_pedida` int(11) NOT NULL DEFAULT 0,
  `qtd_recebida` int(11) NOT NULL DEFAULT 0,
  `valor_unit` decimal(8,2) NOT NULL DEFAULT 0.00,
  `obs` varchar(255) DEFAULT NULL,
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rev_ped` (`ano`,`trimestre`,`classe_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_transferencias
CREATE TABLE IF NOT EXISTS `ebd_transferencias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `classe_origem_id` int(11) DEFAULT NULL,
  `classe_destino_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `aluno_id` (`aluno_id`),
  KEY `classe_destino_id` (`classe_destino_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_travas_congregacao
CREATE TABLE IF NOT EXISTS `ebd_travas_congregacao` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `congregacao_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `data_aula` date NOT NULL,
  `status` enum('ABERTA','FECHADA') NOT NULL DEFAULT 'ABERTA',
  `fechado_por` int(11) DEFAULT NULL,
  `fechado_em` datetime DEFAULT NULL,
  `reaberto_por` int(11) DEFAULT NULL,
  `reaberto_em` datetime DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `atualizado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_trava_cong_data` (`congregacao_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ebd_visitantes
CREATE TABLE IF NOT EXISTS `ebd_visitantes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL,
  `congregacao_id` int(11) NOT NULL DEFAULT 1,
  `data_aula` date NOT NULL,
  `nome` varchar(100) NOT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `convidado_por` varchar(100) DEFAULT NULL,
  `observacao` varchar(255) DEFAULT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `contato_em` datetime DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `id_membro` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vis_data` (`data_aula`),
  KEY `idx_vis_classe` (`classe_id`,`data_aula`),
  KEY `idx_vis_membro` (`id_membro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ia_alertas
CREATE TABLE IF NOT EXISTS `ia_alertas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(60) NOT NULL,
  `titulo` varchar(180) NOT NULL,
  `descricao` text DEFAULT NULL,
  `nivel` enum('baixo','medio','alto','critico') NOT NULL DEFAULT 'medio',
  `referencia_tipo` varchar(60) DEFAULT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `resolvido` tinyint(1) NOT NULL DEFAULT 0,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `resolvido_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`),
  KEY `nivel` (`nivel`),
  KEY `resolvido` (`resolvido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ig_vinculo_log
CREATE TABLE IF NOT EXISTS `ig_vinculo_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) NOT NULL,
  `id_membro` int(11) DEFAULT NULL,
  `acao` varchar(30) NOT NULL,
  `antes` varchar(255) DEFAULT NULL,
  `depois` varchar(255) DEFAULT NULL,
  `usuario` varchar(120) DEFAULT NULL,
  `quando` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_ig_aluno` (`aluno_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- logs_sistema
CREATE TABLE IF NOT EXISTS `logs_sistema` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `acao` varchar(100) NOT NULL,
  `detalhes` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `pagina` varchar(150) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- matriculas_trimestrais
CREATE TABLE IF NOT EXISTS `matriculas_trimestrais` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) DEFAULT NULL,
  `classe_id` int(11) DEFAULT NULL,
  `ano` int(11) DEFAULT NULL,
  `trimestre` int(11) DEFAULT NULL,
  `status` enum('MATRICULADO','REMANEJADO','EVADIDO') DEFAULT 'MATRICULADO',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_matricula_aluno_classe` (`aluno_id`,`classe_id`,`ano`,`trimestre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- mobile_sessions
CREATE TABLE IF NOT EXISTS `mobile_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `dispositivo` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `ultimo_acesso` datetime NOT NULL DEFAULT current_timestamp(),
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- professores
CREATE TABLE IF NOT EXISTS `professores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome_professor` varchar(100) NOT NULL,
  `classe_id` int(11) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `congregacao_id` int(11) DEFAULT 1,
  `whatsapp` varchar(30) DEFAULT NULL,
  `data_nascimento` date DEFAULT NULL,
  `aluno_id` int(11) DEFAULT NULL,
  `status` enum('ATIVO','INATIVO') DEFAULT 'ATIVO',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- push_notifications
CREATE TABLE IF NOT EXISTS `push_notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `titulo` varchar(180) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `lida_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `lida` (`lida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- registros_presenca
CREATE TABLE IF NOT EXISTS `registros_presenca` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aluno_id` int(11) DEFAULT NULL,
  `classe_id` int(11) DEFAULT NULL,
  `data_aula` date NOT NULL,
  `presente` int(11) DEFAULT 0,
  `tem_biblia` int(11) DEFAULT 0,
  `tem_revista` int(11) DEFAULT 0,
  `tem_harpa` tinyint(1) DEFAULT 0,
  `valor_oferta` decimal(10,2) DEFAULT 0.00,
  `chegou_cedo` tinyint(1) DEFAULT 0,
  `hora_chegada` time DEFAULT NULL,
  `visitantes` int(11) DEFAULT 0,
  `congregacao_id` int(11) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_presenca_aluno_classe_data` (`aluno_id`,`classe_id`,`data_aula`),
  KEY `idx_rp_aluno_classe_data` (`aluno_id`,`classe_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- resumo_classe
CREATE TABLE IF NOT EXISTS `resumo_classe` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `classe_id` int(11) NOT NULL,
  `data_aula` date NOT NULL,
  `professor_nome` varchar(100) DEFAULT NULL,
  `presentes` int(11) DEFAULT 0,
  `oferta_total` decimal(10,2) DEFAULT 0.00,
  `visitantes` int(11) DEFAULT 0,
  `congregacao_id` int(11) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_resumo_classe_data` (`classe_id`,`data_aula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- sistema_config
CREATE TABLE IF NOT EXISTS `sistema_config` (
  `parametro` varchar(50) NOT NULL,
  `valor` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`parametro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `nivel` enum('ADMIN','SEDE','SECRETARIO','COORDENADOR','PROFESSOR') NOT NULL,
  `congregacao_id` int(11) DEFAULT NULL,
  `classe_id` int(11) DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_login` datetime DEFAULT NULL,
  `senha_atualizada_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- whatsapp_config
CREATE TABLE IF NOT EXISTS `whatsapp_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL,
  `atualizado_em` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- whatsapp_logs
CREATE TABLE IF NOT EXISTS `whatsapp_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(60) NOT NULL,
  `destino` varchar(80) DEFAULT NULL,
  `nome_destino` varchar(150) DEFAULT NULL,
  `mensagem` text NOT NULL,
  `status` enum('pendente','enviado','erro','ignorado') NOT NULL DEFAULT 'pendente',
  `referencia_tipo` varchar(60) DEFAULT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `enviado_em` datetime DEFAULT NULL,
  `erro` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `tipo` (`tipo`),
  KEY `referencia_tipo` (`referencia_tipo`,`referencia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
