-- Transferencias entre tesourarias e liberacao por congregacao (1.7.0)
-- So cria tabela nova: a coluna dep_idCongregacao e acrescentada pelo
-- dep_instalar(), que confere antes se ela ja existe.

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
