-- Sistema Ezequias - estrutura do banco
-- gerado em 17/12/2026 08:45

CREATE TABLE IF NOT EXISTS `tb_af_config` (
  `cf_chave` varchar(40) NOT NULL,
  `cf_valor` text DEFAULT NULL,
  PRIMARY KEY (`cf_chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_alerta_visto` (
  `av_chave` char(40) NOT NULL,
  `av_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`av_chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_alteracao` (
  `idAlteracao` int(11) NOT NULL AUTO_INCREMENT,
  `alt_tipo` int(11) NOT NULL,
  `alt_idUsuario` int(11) NOT NULL,
  `alt_controle` varchar(200) NOT NULL,
  `alt_justificativa` varchar(400) NOT NULL,
  `alt_nome` varchar(200) NOT NULL,
  `alt_valor` varchar(100) NOT NULL,
  `alt_operacao` varchar(50) NOT NULL,
  `alt_data` varchar(50) NOT NULL,
  `alt_idCongregacao` varchar(50) NOT NULL,
  `alt_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idAlteracao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_alteracao_pedido` (
  `idPed` int(11) NOT NULL AUTO_INCREMENT,
  `ped_tipo` char(1) NOT NULL DEFAULT 'e',
  `ped_idLanc` int(11) NOT NULL DEFAULT 0,
  `ped_acao` varchar(10) NOT NULL DEFAULT 'alterar',
  `ped_idCaixa` int(11) DEFAULT NULL,
  `ped_origem` varchar(150) DEFAULT NULL,
  `ped_antes` text DEFAULT NULL,
  `ped_depois` text DEFAULT NULL,
  `ped_motivo` text DEFAULT NULL,
  `ped_idUsuario` int(11) NOT NULL DEFAULT 0,
  `ped_nomeUsuario` varchar(150) DEFAULT NULL,
  `ped_nivel` int(11) NOT NULL DEFAULT 0,
  `ped_status` varchar(20) NOT NULL DEFAULT 'pendente',
  `ped_criado` datetime DEFAULT NULL,
  `ped_idAdmin` int(11) DEFAULT NULL,
  `ped_nomeAdmin` varchar(150) DEFAULT NULL,
  `ped_resposta` text DEFAULT NULL,
  `ped_respondido` datetime DEFAULT NULL,
  PRIMARY KEY (`idPed`),
  KEY `ix_status` (`ped_status`),
  KEY `ix_lanc` (`ped_tipo`,`ped_idLanc`),
  KEY `ix_usuario` (`ped_idUsuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_apresentacao_infantil` (
  `idApresentacao` int(11) NOT NULL AUTO_INCREMENT,
  `apr_nome` varchar(200) NOT NULL,
  `apr_nascimento` date NOT NULL,
  `apr_sexo` varchar(200) NOT NULL,
  `apr_pai` varchar(200) NOT NULL,
  `apr_mae` varchar(200) NOT NULL,
  `apr_cong` int(11) NOT NULL,
  `apr_idUsuario` int(11) NOT NULL,
  `apr_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idApresentacao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_aud_codigo` (
  `idAudCod` bigint(20) NOT NULL AUTO_INCREMENT,
  `ac_tipo` char(1) NOT NULL,
  `ac_acao` varchar(10) NOT NULL,
  `ac_antes` longtext DEFAULT NULL,
  `ac_depois` longtext DEFAULT NULL,
  `ac_quando` datetime(6) NOT NULL,
  `ac_idUsuario` int(11) DEFAULT NULL,
  `ac_nomeUsuario` varchar(150) DEFAULT NULL,
  `ac_tela` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`idAudCod`),
  KEY `k_q` (`ac_quando`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_aud_lanc` (
  `idAud` bigint(20) NOT NULL AUTO_INCREMENT,
  `al_tabela` varchar(10) NOT NULL,
  `al_acao` varchar(10) NOT NULL,
  `al_idLanc` int(11) NOT NULL,
  `al_antes` longtext DEFAULT NULL,
  `al_depois` longtext DEFAULT NULL,
  `al_quando` datetime(6) NOT NULL,
  `al_idUsuario` int(11) DEFAULT NULL,
  `al_nomeUsuario` varchar(150) DEFAULT NULL,
  `al_tela` varchar(200) DEFAULT NULL,
  `al_ip` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`idAud`),
  KEY `k_quando` (`al_quando`),
  KEY `k_lanc` (`al_tabela`,`al_idLanc`),
  KEY `k_usu` (`al_idUsuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_auditoria_log` (
  `idLog` int(11) NOT NULL AUTO_INCREMENT,
  `au_idUsuario` int(11) NOT NULL DEFAULT 0,
  `au_nomeUsuario` varchar(150) DEFAULT NULL,
  `au_idMembro` int(11) NOT NULL DEFAULT 0,
  `au_quando` datetime DEFAULT NULL,
  `au_ip` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`idLog`),
  KEY `ix_au_membro` (`au_idMembro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_batismo` (
  `idBatismo` int(11) NOT NULL AUTO_INCREMENT,
  `mem_nome` varchar(200) NOT NULL,
  `mem_idCongregacao` int(11) NOT NULL,
  `mem_sexo` int(11) NOT NULL,
  PRIMARY KEY (`idBatismo`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_block_date` (
  `idBlock` int(11) NOT NULL AUTO_INCREMENT,
  `block_in` int(11) NOT NULL,
  `block_out` int(11) NOT NULL,
  `date_in` date NOT NULL,
  `date_out` date NOT NULL,
  PRIMARY KEY (`idBlock`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_cargo` (
  `idCargo` int(11) NOT NULL AUTO_INCREMENT,
  `cargo_idMembro` int(11) NOT NULL,
  `cargo_tipo` int(11) NOT NULL,
  `cargo_valor` varchar(200) NOT NULL,
  `cargo_entrada` varchar(20) DEFAULT NULL,
  `cargo_saida` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`idCargo`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_carne` (
  `idCarne` int(11) NOT NULL AUTO_INCREMENT,
  `carne_idEntrada` int(11) NOT NULL,
  `carne_numero` int(11) NOT NULL,
  PRIMARY KEY (`idCarne`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_carta` (
  `idCartaGerada` int(11) NOT NULL AUTO_INCREMENT,
  `carta_idMembro` int(11) NOT NULL,
  `carta_destino` varchar(100) NOT NULL,
  `carta_data` varchar(30) NOT NULL,
  `carta_tipo` varchar(30) NOT NULL,
  `carta_observacoes` varchar(300) NOT NULL,
  `carta_idUsuario` int(11) NOT NULL,
  `carta_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idCartaGerada`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_categoria_codigo` (
  `idCategoria` int(11) NOT NULL AUTO_INCREMENT,
  `cat_nome` varchar(100) NOT NULL,
  PRIMARY KEY (`idCategoria`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_certificado` (
  `idCertificado` int(11) NOT NULL AUTO_INCREMENT,
  `cert_tipo` varchar(20) NOT NULL,
  `cert_nome` varchar(200) NOT NULL,
  `cert_sexo` varchar(2) DEFAULT NULL,
  `cert_pai` varchar(200) DEFAULT NULL,
  `cert_mae` varchar(200) DEFAULT NULL,
  `cert_nascimento` date DEFAULT NULL,
  `cert_data` date DEFAULT NULL,
  `cert_cong` int(11) DEFAULT NULL,
  `cert_ministrante` varchar(200) DEFAULT NULL,
  `cert_modelo` varchar(30) DEFAULT NULL,
  `cert_livro` int(11) DEFAULT 1,
  `cert_folha` int(11) DEFAULT 1,
  `cert_numero` int(11) DEFAULT 1,
  `cert_hash` varchar(40) DEFAULT NULL,
  `cert_idUsuario` int(11) DEFAULT NULL,
  `cert_criado` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idCertificado`),
  KEY `k_hash` (`cert_hash`),
  KEY `k_tipo` (`cert_tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_codigo_caixa` (
  `cc_tipo` char(1) NOT NULL,
  `cc_numero` int(11) NOT NULL,
  `cc_idCaixa` int(11) NOT NULL,
  PRIMARY KEY (`cc_tipo`,`cc_idCaixa`,`cc_numero`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_codigo_entrada` (
  `idCodigoEntrada` int(11) NOT NULL AUTO_INCREMENT,
  `codE_numero` int(11) NOT NULL,
  `codE_descricao` varchar(100) NOT NULL,
  PRIMARY KEY (`idCodigoEntrada`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_codigo_historico` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quando` datetime NOT NULL,
  `usuario` varchar(120) NOT NULL DEFAULT '',
  `acao` varchar(20) NOT NULL,
  `tipo` char(1) NOT NULL,
  `resumo` varchar(400) NOT NULL DEFAULT '',
  `linha_apagada` mediumtext DEFAULT NULL,
  `ids_movidos` mediumtext DEFAULT NULL,
  `origem` int(11) DEFAULT NULL,
  `destino` int(11) DEFAULT NULL,
  `desfeito` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_codigo_saida` (
  `idCodigoSaida` int(11) NOT NULL AUTO_INCREMENT,
  `codS_numero` int(11) NOT NULL,
  `codS_descricao` varchar(100) NOT NULL,
  `codS_categoria` int(11) NOT NULL,
  PRIMARY KEY (`idCodigoSaida`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_complemento` (
  `idComplemento` int(11) NOT NULL AUTO_INCREMENT,
  `comp_idMembro` int(11) NOT NULL,
  `comp_naturalidade` varchar(100) DEFAULT NULL,
  `comp_estadoCivil` varchar(30) DEFAULT NULL,
  `comp_conjuge` varchar(200) DEFAULT NULL,
  `comp_dataCasamento` varchar(30) DEFAULT NULL,
  `comp_evConjuge` varchar(10) DEFAULT NULL,
  `comp_escolaridade` varchar(100) DEFAULT NULL,
  `comp_profissao` varchar(100) DEFAULT NULL,
  `comp_filhos` varchar(10) DEFAULT NULL,
  `comp_numFilhos` int(11) DEFAULT NULL,
  `comp_pai` varchar(200) DEFAULT NULL,
  `comp_mae` varchar(200) DEFAULT NULL,
  `comp_dataConversao` varchar(50) DEFAULT NULL,
  `comp_dataBatismo` varchar(50) DEFAULT NULL,
  `comp_dataAdmissao` varchar(100) DEFAULT NULL,
  `comp_localBatismo` varchar(200) DEFAULT NULL,
  `comp_batismoES` varchar(10) DEFAULT NULL,
  `comp_congregacao` int(11) DEFAULT NULL,
  PRIMARY KEY (`idComplemento`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_comprovante` (
  `idComp` int(11) NOT NULL AUTO_INCREMENT,
  `cp_idSaida` int(11) NOT NULL,
  `cp_arquivo` varchar(200) NOT NULL,
  `cp_nome` varchar(200) DEFAULT NULL,
  `cp_mime` varchar(80) DEFAULT NULL,
  `cp_tamanho` int(11) DEFAULT NULL,
  `cp_idUsuario` int(11) DEFAULT NULL,
  `cp_nomeUsuario` varchar(150) DEFAULT NULL,
  `cp_quando` datetime DEFAULT NULL,
  `cp_status` tinyint(4) NOT NULL DEFAULT 1,
  `cp_preview` text DEFAULT NULL,
  PRIMARY KEY (`idComp`),
  KEY `k_s` (`cp_idSaida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_conciliacao` (
  `idConc` int(11) NOT NULL AUTO_INCREMENT,
  `co_ano` int(11) NOT NULL,
  `co_mes` int(11) NOT NULL,
  `co_idCaixa` int(11) NOT NULL,
  `co_banco` decimal(12,2) NOT NULL DEFAULT 0.00,
  `co_especie` decimal(12,2) NOT NULL DEFAULT 0.00,
  `co_sistema` decimal(12,2) NOT NULL DEFAULT 0.00,
  `co_obs` text DEFAULT NULL,
  `co_arquivo` varchar(200) DEFAULT NULL,
  `co_idUsuario` int(11) DEFAULT NULL,
  `co_nomeUsuario` varchar(150) DEFAULT NULL,
  `co_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`idConc`),
  UNIQUE KEY `uk` (`co_ano`,`co_mes`,`co_idCaixa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_congregacao` (
  `idCongregacao` int(11) NOT NULL AUTO_INCREMENT,
  `cong_nome` varchar(200) NOT NULL,
  `cong_endereco` varchar(300) NOT NULL,
  `cong_idResponsavel` int(11) DEFAULT NULL,
  PRIMARY KEY (`idCongregacao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_credencial` (
  `idCredencialGerada` int(11) NOT NULL AUTO_INCREMENT,
  `cred_idMembro` int(11) NOT NULL,
  `cred_cargoEclesiastico` varchar(100) NOT NULL,
  `cred_data` varchar(30) NOT NULL,
  `cred_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idCredencialGerada`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_demonstrativo_envio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(40) DEFAULT NULL,
  `periodo` varchar(20) NOT NULL,
  `para` varchar(200) NOT NULL DEFAULT '',
  `ok` tinyint(4) NOT NULL DEFAULT 0,
  `msg` varchar(500) NOT NULL DEFAULT '',
  `tentativas` int(11) NOT NULL DEFAULT 1,
  `criado` datetime NOT NULL,
  `ultima` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_demonstrativo_mapa` (
  `tipo` char(1) NOT NULL,
  `codigo` int(11) NOT NULL,
  `linha` varchar(30) NOT NULL,
  PRIMARY KEY (`tipo`,`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_departamento` (
  `idDepartamento` int(11) NOT NULL AUTO_INCREMENT,
  `dep_nome` varchar(120) NOT NULL,
  `dep_descricao` varchar(300) NOT NULL DEFAULT '',
  `dep_cor` varchar(10) NOT NULL DEFAULT '#db2777',
  `dep_icone` varchar(40) NOT NULL DEFAULT 'fa-users',
  `dep_status` tinyint(4) NOT NULL DEFAULT 1,
  `dep_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `dep_idCaixa` int(11) DEFAULT NULL,
  `dep_idCongregacao` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idDepartamento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_departamento_evento` (
  `idDepEvento` int(11) NOT NULL AUTO_INCREMENT,
  `de_idDepartamento` int(11) NOT NULL,
  `de_titulo` varchar(200) NOT NULL,
  `de_data` date NOT NULL,
  `de_hora` varchar(10) NOT NULL DEFAULT '',
  `de_local` varchar(200) NOT NULL DEFAULT '',
  `de_descricao` varchar(1000) NOT NULL DEFAULT '',
  `de_idUsuario` int(11) NOT NULL DEFAULT 0,
  `de_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idDepEvento`),
  KEY `dep_data` (`de_idDepartamento`,`de_data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_departamento_membro` (
  `idDepMembro` int(11) NOT NULL AUTO_INCREMENT,
  `dm_idDepartamento` int(11) NOT NULL,
  `dm_idMembro` int(11) NOT NULL,
  `dm_funcao` varchar(100) NOT NULL DEFAULT '',
  `dm_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idDepMembro`),
  UNIQUE KEY `dep_membro` (`dm_idDepartamento`,`dm_idMembro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_departamento_usuario` (
  `du_idUsuario` int(11) NOT NULL,
  `du_idDepartamento` int(11) NOT NULL,
  PRIMARY KEY (`du_idUsuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_ebd_oferta` (
  `idOf` int(11) NOT NULL AUTO_INCREMENT,
  `of_data` date NOT NULL,
  `of_classe` int(11) NOT NULL,
  `of_classe_nome` varchar(80) DEFAULT NULL,
  `of_valor` decimal(10,2) NOT NULL,
  `of_idEntrada` int(11) NOT NULL,
  `of_enviado_por` varchar(150) DEFAULT NULL,
  `of_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`idOf`),
  KEY `k` (`of_data`,`of_classe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_ebd_oferta_manual` (
  `idOm` int(11) NOT NULL AUTO_INCREMENT,
  `om_data` date NOT NULL,
  `om_classe` int(11) NOT NULL,
  `om_classe_nome` varchar(80) DEFAULT NULL,
  `om_valor` decimal(10,2) NOT NULL,
  `om_por` varchar(150) DEFAULT NULL,
  `om_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`idOm`),
  KEY `k` (`om_data`,`om_classe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_endereco` (
  `idEndereco` int(11) NOT NULL AUTO_INCREMENT,
  `end_idMembro` int(11) NOT NULL,
  `end_logradouro` varchar(100) DEFAULT NULL,
  `end_numero` varchar(5) DEFAULT NULL,
  `end_complemento` varchar(100) DEFAULT NULL,
  `end_bairro` varchar(80) DEFAULT NULL,
  `end_cep` varchar(20) DEFAULT NULL,
  `end_cidade` varchar(80) NOT NULL DEFAULT 'Cedro',
  `end_estado` varchar(2) NOT NULL DEFAULT 'CE',
  PRIMARY KEY (`idEndereco`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_entrada` (
  `idEntrada` int(11) NOT NULL AUTO_INCREMENT,
  `ent_idMembro` int(11) NOT NULL,
  `ent_nomeContribuinte` varchar(200) NOT NULL,
  `ent_idOperacao` int(11) NOT NULL,
  `ent_idCaixa` int(11) NOT NULL,
  `ent_valor` double NOT NULL,
  `ent_data` date NOT NULL,
  `ent_idCongregacao` int(11) NOT NULL,
  `ent_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `ent_idUsuario` int(11) NOT NULL,
  PRIMARY KEY (`idEntrada`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_evento` (
  `idEvento` int(11) NOT NULL AUTO_INCREMENT,
  `evt_titulo` varchar(300) NOT NULL,
  `evt_data` date NOT NULL,
  `evt_hora` varchar(20) NOT NULL,
  `evt_idCongregacao` int(11) DEFAULT NULL,
  `evt_idUsuario` int(11) NOT NULL,
  `evt_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idEvento`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_exclusao` (
  `idExclusao` int(11) NOT NULL AUTO_INCREMENT,
  `exc_tipo` int(11) NOT NULL,
  `exc_idUsuario` int(11) NOT NULL,
  `exc_controle` varchar(200) NOT NULL,
  `exc_justificativa` varchar(400) NOT NULL,
  `exc_nome` varchar(200) NOT NULL,
  `exc_valor` varchar(100) NOT NULL,
  `exc_operacao` varchar(50) NOT NULL,
  `exc_data` varchar(50) NOT NULL,
  `exc_idCongregacao` varchar(50) NOT NULL,
  `exc_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idExclusao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_fechamento` (
  `idFech` int(11) NOT NULL AUTO_INCREMENT,
  `fc_ano` int(11) NOT NULL,
  `fc_mes` int(11) NOT NULL,
  `fc_versao` int(11) NOT NULL DEFAULT 1,
  `fc_dados` longtext NOT NULL,
  `fc_hash` char(64) NOT NULL,
  `fc_idUsuario` int(11) DEFAULT NULL,
  `fc_nomeUsuario` varchar(150) DEFAULT NULL,
  `fc_quando` datetime DEFAULT NULL,
  `fc_obs` text DEFAULT NULL,
  PRIMARY KEY (`idFech`),
  KEY `k_mes` (`fc_ano`,`fc_mes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_folha_pagamento` (
  `idPessoa` int(11) NOT NULL AUTO_INCREMENT,
  `fp_idMembro` int(11) NOT NULL,
  `fp_funcao` varchar(200) NOT NULL,
  `fp_valor` float NOT NULL,
  `fp_idCongregacao` int(11) NOT NULL,
  `fp_status` int(11) NOT NULL,
  `fp_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `fp_idUsuario` int(11) NOT NULL,
  PRIMARY KEY (`idPessoa`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_fundo` (
  `idFundo` int(11) NOT NULL AUTO_INCREMENT,
  `fu_nome` varchar(120) NOT NULL,
  `fu_idCaixa` int(11) NOT NULL,
  `fu_idCaixaOrigem` int(11) NOT NULL,
  `fu_setor` varchar(20) NOT NULL DEFAULT 'igreja',
  `fu_status` tinyint(4) NOT NULL DEFAULT 1,
  `fu_criado` datetime DEFAULT NULL,
  PRIMARY KEY (`idFundo`),
  UNIQUE KEY `uk_cx` (`fu_idCaixa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_fundo_log` (
  `idLog` int(11) NOT NULL AUTO_INCREMENT,
  `fl_idFundo` int(11) DEFAULT NULL,
  `fl_idUsuario` int(11) DEFAULT NULL,
  `fl_nomeUsuario` varchar(150) DEFAULT NULL,
  `fl_acao` varchar(40) NOT NULL,
  `fl_detalhe` text DEFAULT NULL,
  `fl_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`idLog`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_fundo_repasse` (
  `idFR` int(11) NOT NULL AUTO_INCREMENT,
  `fr_idFundo` int(11) NOT NULL,
  `fr_ano` int(11) NOT NULL,
  `fr_mes` int(11) NOT NULL,
  `fr_valor` decimal(12,2) NOT NULL,
  `fr_idSaida` int(11) DEFAULT NULL,
  `fr_idEntrada` int(11) DEFAULT NULL,
  `fr_idUsuario` int(11) DEFAULT NULL,
  `fr_nomeUsuario` varchar(150) DEFAULT NULL,
  `fr_criado` datetime DEFAULT NULL,
  PRIMARY KEY (`idFR`),
  UNIQUE KEY `uk_mes` (`fr_idFundo`,`fr_ano`,`fr_mes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_fundo_transporte` (
  `idEntrada` int(11) NOT NULL,
  `ft_obs` varchar(255) DEFAULT NULL,
  `ft_criado` datetime DEFAULT NULL,
  PRIMARY KEY (`idEntrada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_img_congregacao` (
  `idImagem` int(11) NOT NULL AUTO_INCREMENT,
  `img_idCongregacao` int(11) NOT NULL,
  `img_link` varchar(200) NOT NULL,
  PRIMARY KEY (`idImagem`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_info_consulta` (
  `idConsulta` int(11) NOT NULL AUTO_INCREMENT,
  `info_cpf` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `info_ip` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `info_browser` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `info_so` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `info_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idConsulta`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_info_login` (
  `idLogin` int(11) NOT NULL AUTO_INCREMENT,
  `info_idUsuario` int(11) NOT NULL,
  `info_idCongregacao` int(11) NOT NULL,
  `info_ip` varchar(200) DEFAULT NULL,
  `info_browser` varchar(200) DEFAULT NULL,
  `info_so` varchar(200) DEFAULT NULL,
  `info_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idLogin`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_item_saida` (
  `idItemSaida` int(11) NOT NULL AUTO_INCREMENT,
  `sai_idSaidaProduto` int(11) NOT NULL,
  `sai_idProduto` int(11) NOT NULL,
  `sai_quantidade` int(11) NOT NULL,
  PRIMARY KEY (`idItemSaida`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_lc_item` (
  `idItem` int(11) NOT NULL AUTO_INCREMENT,
  `it_idLote` int(11) NOT NULL,
  `it_idMembro` int(11) NOT NULL DEFAULT 1,
  `it_nome` varchar(200) NOT NULL,
  `it_idOperacao` int(11) NOT NULL,
  `it_valor` decimal(12,2) NOT NULL,
  `it_data` date NOT NULL,
  `it_status` varchar(20) NOT NULL DEFAULT 'pendente',
  `it_idEntrada` int(11) DEFAULT NULL,
  `it_data_caixa` date DEFAULT NULL,
  `it_motivo` varchar(255) DEFAULT NULL,
  `it_criado` datetime DEFAULT NULL,
  PRIMARY KEY (`idItem`),
  KEY `ix_lc_lote` (`it_idLote`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_lc_link` (
  `idLink` int(11) NOT NULL AUTO_INCREMENT,
  `lk_idCongregacao` int(11) NOT NULL,
  `lk_token` varchar(64) NOT NULL,
  `lk_pin_hash` varchar(255) NOT NULL,
  `lk_caixas` varchar(100) NOT NULL DEFAULT '1',
  `lk_responsavel` varchar(150) DEFAULT NULL,
  `lk_ativo` tinyint(4) NOT NULL DEFAULT 1,
  `lk_falhas` int(11) NOT NULL DEFAULT 0,
  `lk_bloqueado_ate` datetime DEFAULT NULL,
  `lk_criado` datetime DEFAULT NULL,
  `lk_idUsuario` int(11) DEFAULT NULL,
  `lk_nomeUsuario` varchar(150) DEFAULT NULL,
  `lk_ultimo_uso` datetime DEFAULT NULL,
  PRIMARY KEY (`idLink`),
  UNIQUE KEY `ux_lc_token` (`lk_token`),
  KEY `ix_lc_cong` (`lk_idCongregacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_lc_lote` (
  `idLote` int(11) NOT NULL AUTO_INCREMENT,
  `lt_idLink` int(11) NOT NULL,
  `lt_idCongregacao` int(11) NOT NULL,
  `lt_idCaixa` int(11) NOT NULL,
  `lt_status` varchar(20) NOT NULL DEFAULT 'rascunho',
  `lt_responsavel` varchar(150) DEFAULT NULL,
  `lt_obs` text DEFAULT NULL,
  `lt_criado` datetime DEFAULT NULL,
  `lt_enviado` datetime DEFAULT NULL,
  `lt_ip` varchar(45) DEFAULT NULL,
  `lt_idAprovador` int(11) DEFAULT NULL,
  `lt_nomeAprovador` varchar(150) DEFAULT NULL,
  `lt_aprovado_em` datetime DEFAULT NULL,
  `lt_mes_ref` char(7) DEFAULT NULL,
  `lt_resposta` text DEFAULT NULL,
  `lt_qtd_aprovada` int(11) NOT NULL DEFAULT 0,
  `lt_total_aprovado` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`idLote`),
  KEY `ix_lc_status` (`lt_status`),
  KEY `ix_lc_link` (`lt_idLink`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_liberacao_log` (
  `idLog` int(11) NOT NULL AUTO_INCREMENT,
  `log_idLib` int(11) DEFAULT NULL,
  `log_idUsuario` int(11) DEFAULT NULL,
  `log_nomeUsuario` varchar(150) DEFAULT NULL,
  `log_acao` varchar(40) DEFAULT NULL,
  `log_data_lanc` date DEFAULT NULL,
  `log_valor` decimal(12,2) DEFAULT NULL,
  `log_detalhe` varchar(255) DEFAULT NULL,
  `log_quando` datetime DEFAULT NULL,
  PRIMARY KEY (`idLog`),
  KEY `idx_log_lib` (`log_idLib`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_liberacao_mes` (
  `idLib` int(11) NOT NULL AUTO_INCREMENT,
  `lib_idUsuario` int(11) NOT NULL,
  `lib_nomeUsuario` varchar(150) DEFAULT NULL,
  `lib_nivel` int(11) DEFAULT NULL,
  `lib_data_ini` date NOT NULL,
  `lib_data_fim` date NOT NULL,
  `lib_motivo` text DEFAULT NULL,
  `lib_dias` int(11) NOT NULL DEFAULT 5,
  `lib_status` varchar(20) NOT NULL DEFAULT 'pendente',
  `lib_valido_ate` datetime DEFAULT NULL,
  `lib_idAdmin` int(11) DEFAULT NULL,
  `lib_nomeAdmin` varchar(150) DEFAULT NULL,
  `lib_resposta` text DEFAULT NULL,
  `lib_criado` datetime DEFAULT NULL,
  `lib_respondido` datetime DEFAULT NULL,
  PRIMARY KEY (`idLib`),
  KEY `idx_lib_usuario` (`lib_idUsuario`),
  KEY `idx_lib_status` (`lib_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `tb_log_carteirinha` (
  `idLog` int(11) NOT NULL AUTO_INCREMENT,
  `log_idMembro` int(11) NOT NULL,
  `log_ip` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `log_browser` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `log_so` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `log_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `log_status_consulta` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  PRIMARY KEY (`idLog`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_membro` (
  `idMembro` int(11) NOT NULL AUTO_INCREMENT,
  `mem_nome` varchar(300) NOT NULL,
  `mem_telefone` varchar(20) NOT NULL,
  `mem_foto` varchar(100) NOT NULL,
  `mem_sexo` varchar(10) NOT NULL,
  `mem_email` varchar(200) NOT NULL,
  `mem_cpf` varchar(50) NOT NULL,
  `mem_rg` varchar(50) NOT NULL,
  `mem_emissorRg` varchar(20) NOT NULL,
  `mem_nascimento` varchar(20) NOT NULL,
  `mem_whats` varchar(10) NOT NULL,
  `mem_status` varchar(50) NOT NULL,
  `mem_hash` longtext DEFAULT NULL,
  `mem_createTime` datetime NOT NULL DEFAULT current_timestamp(),
  `mem_last_update` datetime DEFAULT current_timestamp(),
  `mem_idUsuario` int(11) DEFAULT NULL,
  PRIMARY KEY (`idMembro`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_nivel` (
  `idNivel` int(11) NOT NULL AUTO_INCREMENT,
  `niv_nivel` int(11) NOT NULL,
  `niv_descricao` varchar(30) NOT NULL,
  PRIMARY KEY (`idNivel`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_obra` (
  `idObra` int(11) NOT NULL AUTO_INCREMENT,
  `obr_nome` varchar(150) NOT NULL,
  `obr_descricao` varchar(600) NOT NULL DEFAULT '',
  `obr_orcamento` decimal(14,2) NOT NULL DEFAULT 0.00,
  `obr_inicio` date DEFAULT NULL,
  `obr_fim` date DEFAULT NULL,
  `obr_status` tinyint(4) NOT NULL DEFAULT 1,
  `obr_criado_por` int(11) NOT NULL DEFAULT 0,
  `obr_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idObra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_acesso` (
  `oa_idObra` int(11) NOT NULL,
  `oa_idUsuario` int(11) NOT NULL,
  `oa_papel` varchar(20) NOT NULL DEFAULT 'consulta',
  PRIMARY KEY (`oa_idObra`,`oa_idUsuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_anexo` (
  `idAnexo` int(11) NOT NULL AUTO_INCREMENT,
  `an_idLanc` int(11) NOT NULL,
  `an_arquivo` varchar(120) NOT NULL,
  `an_nome` varchar(200) NOT NULL DEFAULT '',
  `an_mime` varchar(80) NOT NULL DEFAULT '',
  `an_tamanho` int(11) NOT NULL DEFAULT 0,
  `an_status` tinyint(4) NOT NULL DEFAULT 1,
  `an_enviado_por` int(11) NOT NULL DEFAULT 0,
  `an_enviado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idAnexo`),
  KEY `lanc` (`an_idLanc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_fornecedor` (
  `idFornecedor` int(11) NOT NULL AUTO_INCREMENT,
  `of_nome` varchar(150) NOT NULL,
  `of_documento` varchar(30) NOT NULL DEFAULT '',
  `of_telefone` varchar(30) NOT NULL DEFAULT '',
  `of_obs` varchar(300) NOT NULL DEFAULT '',
  `of_status` tinyint(4) NOT NULL DEFAULT 1,
  `of_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idFornecedor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_lanc` (
  `idLanc` int(11) NOT NULL AUTO_INCREMENT,
  `ol_idObra` int(11) NOT NULL,
  `ol_tipo` char(1) NOT NULL,
  `ol_data` date NOT NULL,
  `ol_valor` decimal(14,2) NOT NULL,
  `ol_categoria` varchar(80) NOT NULL DEFAULT '',
  `ol_idCongregacao` int(11) DEFAULT NULL,
  `ol_origem` varchar(150) NOT NULL DEFAULT '',
  `ol_idFornecedor` int(11) DEFAULT NULL,
  `ol_forma` varchar(40) NOT NULL DEFAULT '',
  `ol_descricao` varchar(600) NOT NULL DEFAULT '',
  `ol_documento` varchar(80) NOT NULL DEFAULT '',
  `ol_status` tinyint(4) NOT NULL DEFAULT 1,
  `ol_criado_por` int(11) NOT NULL DEFAULT 0,
  `ol_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `ol_alterado_em` datetime DEFAULT NULL,
  `ol_idRepasse` int(11) DEFAULT NULL,
  PRIMARY KEY (`idLanc`),
  KEY `obra_data` (`ol_idObra`,`ol_status`,`ol_data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_log` (
  `idLog` int(11) NOT NULL AUTO_INCREMENT,
  `lg_idObra` int(11) NOT NULL DEFAULT 0,
  `lg_idLanc` int(11) NOT NULL DEFAULT 0,
  `lg_idUsuario` int(11) NOT NULL DEFAULT 0,
  `lg_acao` varchar(40) NOT NULL,
  `lg_detalhe` varchar(1000) NOT NULL DEFAULT '',
  `lg_ip` varchar(45) NOT NULL DEFAULT '',
  `lg_em` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idLog`),
  KEY `obra` (`lg_idObra`,`lg_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_repasse` (
  `idRepasse` int(11) NOT NULL AUTO_INCREMENT,
  `rp_destino` varchar(10) NOT NULL,
  `rp_idObra` int(11) DEFAULT NULL,
  `rp_idCaixa` int(11) DEFAULT NULL,
  `rp_destino_nome` varchar(150) NOT NULL DEFAULT '',
  `rp_valor` decimal(14,2) NOT NULL,
  `rp_motivo` varchar(600) NOT NULL DEFAULT '',
  `rp_status` tinyint(4) NOT NULL DEFAULT 0,
  `rp_solicitante` int(11) NOT NULL DEFAULT 0,
  `rp_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `rp_autorizado_por` int(11) DEFAULT NULL,
  `rp_autorizado_em` datetime DEFAULT NULL,
  `rp_executado_por` int(11) DEFAULT NULL,
  `rp_executado_em` datetime DEFAULT NULL,
  `rp_data` date DEFAULT NULL,
  `rp_forma` varchar(40) NOT NULL DEFAULT '',
  `rp_idSaida` int(11) DEFAULT NULL,
  `rp_idEntrada` int(11) DEFAULT NULL,
  `rp_idLanc` int(11) DEFAULT NULL,
  `rp_obs` varchar(600) NOT NULL DEFAULT '',
  `rp_idCaixaOrigem` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`idRepasse`),
  KEY `st` (`rp_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_obra_solicitacao` (
  `idSolic` int(11) NOT NULL AUTO_INCREMENT,
  `os_idLanc` int(11) NOT NULL,
  `os_tipo` varchar(10) NOT NULL,
  `os_dados` text DEFAULT NULL,
  `os_motivo` varchar(600) NOT NULL DEFAULT '',
  `os_solicitante` int(11) NOT NULL DEFAULT 0,
  `os_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `os_status` tinyint(4) NOT NULL DEFAULT 0,
  `os_decidido_por` int(11) DEFAULT NULL,
  `os_decidido_em` datetime DEFAULT NULL,
  `os_obs` varchar(600) NOT NULL DEFAULT '',
  PRIMARY KEY (`idSolic`),
  KEY `st` (`os_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_ocorrencia` (
  `idOcorrencia` int(11) NOT NULL AUTO_INCREMENT,
  `oc_idMembro` int(11) NOT NULL,
  `oc_titulo` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `oc_descricao` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `oc_idUsuario` int(11) NOT NULL,
  `oc_data` date NOT NULL,
  `create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idOcorrencia`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_produto` (
  `idProduto` int(11) NOT NULL AUTO_INCREMENT,
  `prod_nome` varchar(200) NOT NULL,
  `prod_status` int(11) NOT NULL,
  PRIMARY KEY (`idProduto`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_recibo` (
  `idRecibo` int(11) NOT NULL AUTO_INCREMENT,
  `rec_nome` varchar(200) NOT NULL,
  `rec_idCongregacao` int(11) NOT NULL,
  `rec_valor` decimal(15,2) NOT NULL,
  `rec_referencia` varchar(300) NOT NULL,
  `rec_cpf_cnpj` varchar(100) NOT NULL,
  `rec_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `rec_idUsuario` int(11) NOT NULL,
  PRIMARY KEY (`idRecibo`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_redefinicao_senha` (
  `idRedefinicao` int(11) NOT NULL AUTO_INCREMENT,
  `red_idUsuario` int(11) DEFAULT NULL,
  `red_hash` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `red_data_pedido` datetime DEFAULT NULL,
  `red_expiracao` datetime DEFAULT NULL,
  PRIMARY KEY (`idRedefinicao`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_saida` (
  `idSaida` int(11) NOT NULL AUTO_INCREMENT,
  `sai_idMembro` varchar(200) NOT NULL,
  `sai_nomeRecebedor` varchar(200) NOT NULL,
  `sai_idOperacao` int(11) NOT NULL,
  `sai_idCaixa` int(11) NOT NULL,
  `sai_valor` double NOT NULL,
  `sai_data` date NOT NULL,
  `sai_idCategoria` int(11) NOT NULL,
  `sai_idCongregacao` int(11) NOT NULL,
  `sai_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `sai_idUsuario` int(11) NOT NULL,
  PRIMARY KEY (`idSaida`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_saida_produto` (
  `idSaidaProduto` int(11) NOT NULL AUTO_INCREMENT,
  `sai_responsavel` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `sai_idCongregacao` int(11) NOT NULL,
  `sai_data` date NOT NULL,
  `sai_idUsuario` int(11) NOT NULL,
  `sai_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`idSaidaProduto`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_status` (
  `idStatus` int(11) NOT NULL AUTO_INCREMENT,
  `status_valor` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  PRIMARY KEY (`idStatus`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_tema_config` (
  `chave` varchar(60) NOT NULL,
  `valor` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_tipo_caixa` (
  `idCaixa` int(11) NOT NULL AUTO_INCREMENT,
  `caixa_nome` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `caixa_status` int(11) NOT NULL,
  PRIMARY KEY (`idCaixa`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_usuario` (
  `idUsuario` int(11) NOT NULL AUTO_INCREMENT,
  `usu_nome` varchar(50) NOT NULL,
  `usu_email` varchar(100) NOT NULL,
  `usu_senha` varchar(200) NOT NULL,
  `usu_hash` varchar(200) NOT NULL,
  `usu_congregacao` int(11) NOT NULL,
  `usu_status` int(11) NOT NULL,
  `usu_last_login` datetime NOT NULL,
  `usu_create_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `usu_nivel` int(11) NOT NULL,
  `usu_foto` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`idUsuario`),
  UNIQUE KEY `usuEmail_UNIQUE` (`usu_email`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE IF NOT EXISTS `tb_zap_config` (
  `chave` varchar(60) NOT NULL,
  `valor` mediumtext NOT NULL,
  PRIMARY KEY (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_zap_fila` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(20) NOT NULL,
  `destino` varchar(80) NOT NULL,
  `nome` varchar(150) NOT NULL DEFAULT '',
  `texto` text NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'pendente',
  `tentativas` int(11) NOT NULL DEFAULT 0,
  `erro` varchar(255) NOT NULL DEFAULT '',
  `unica` varchar(90) DEFAULT NULL,
  `criado` datetime NOT NULL,
  `enviado` datetime DEFAULT NULL,
  `por` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `u_unica` (`unica`),
  KEY `k_status` (`status`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE IF NOT EXISTS `tb_transferencia` (
  `idTransferencia` int(11) NOT NULL AUTO_INCREMENT,
  `tr_origem_cong` int(11) NOT NULL,
  `tr_origem_caixa` int(11) NOT NULL,
  `tr_destino_cong` int(11) NOT NULL,
  `tr_destino_caixa` int(11) NOT NULL,
  `tr_valor` decimal(14,2) NOT NULL,
  `tr_data` date NOT NULL,
  `tr_forma` varchar(40) NOT NULL DEFAULT '',
  `tr_motivo` varchar(600) NOT NULL DEFAULT '',
  `tr_status` tinyint(4) NOT NULL DEFAULT 0,
  `tr_criado_por` int(11) NOT NULL DEFAULT 0,
  `tr_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `tr_confirmado_por` int(11) DEFAULT NULL,
  `tr_confirmado_em` datetime DEFAULT NULL,
  `tr_idSaida` int(11) DEFAULT NULL,
  `tr_idEntrada` int(11) DEFAULT NULL,
  `tr_obs` varchar(600) NOT NULL DEFAULT '',
  PRIMARY KEY (`idTransferencia`),
  KEY `st` (`tr_status`),
  KEY `oc` (`tr_origem_cong`),
  KEY `dc` (`tr_destino_cong`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tb_cong_permissao` (
  `cp_idCongregacao` int(11) NOT NULL,
  `cp_modulo` varchar(40) NOT NULL,
  `cp_liberado` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`cp_idCongregacao`,`cp_modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
