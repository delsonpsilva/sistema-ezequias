-- Sistema Ezequias - conteudo padrao (igual em qualquer igreja)

INSERT INTO `tb_af_config` (`cf_chave`,`cf_valor`) VALUES
('ebd_oferta_codigo','2');

INSERT INTO `tb_categoria_codigo` (`idCategoria`,`cat_nome`) VALUES
('1','Geral'),
('2','Alimentação'),
('12','Saldo p/ mês seguinte (não é gasto)'),
('4','Pessoal'),
('5','Serviços'),
('6','Aquisições'),
('7','Transporte'),
('8','Fundo Patrimonial'),
('9','Impostos'),
('11','Despesas Recorrentes');

INSERT INTO `tb_codigo_entrada` (`idCodigoEntrada`,`codE_numero`,`codE_descricao`) VALUES
('21','8','Oferta Missões'),
('35','98','Ajuste de saldo (correção)'),
('3','1','Dízimo'),
('7','2','Oferta da EBD'),
('37','41','Repasse do Caixa da Igreja'),
('11','3','Ofertas de culto'),
('12','36','Outros'),
('16','6','Votos Voluntários'),
('25','30','Venda de Bens'),
('36','91','Saldo anterior (sobra do mês passado)'),
('31','20','Aluguel para Evento'),
('32','50','Campanha para Construção'),
('33','99','Fundo Patrimonial'),
('34','22','Mantenedor de Missões');

INSERT INTO `tb_codigo_saida` (`idCodigoSaida`,`codS_numero`,`codS_descricao`,`codS_categoria`) VALUES
('5','205','Oferta a pregadores e cantores convidados','1'),
('6','206','Ação social (cestas básicas e auxílios)','4'),
('7','207','CEADEP - Inscrições e taxas (AGO, EBO, eventos)','1'),
('8','208','CEADEP - Contribuição (Fundo Convencional)','1'),
('11','211','Eventos e festividades','1'),
('12','212','Ressarcimento','1'),
('13','213','Despesa Administrativas','1'),
('14','214','Despesa da EBD','1'),
('15','215','Despesas Diversas','1'),
('17','217','Despesa Santa Ceia','1'),
('19','231','Auxílio Pastoral','4'),
('20','232','Auxílio Obreiro','4'),
('22','234','Auxílio Tesoureiro','4'),
('24','236','Auxílio Zelador','4'),
('26','238','Aluguéis (espaços, mesas e utensílios)','4'),
('33','245','Férias','4'),
('34','246','13º Salário','4'),
('35','247','Auxílio Missionário','4'),
('37','255','Manutenção e instalação de equipamentos (som, ar, impressora)','5'),
('40','258','Manutenção de Veículos','5'),
('45','263','Serviços de Frete','5'),
('46','264','Serviços de construção, reforma e manutenção predial','5'),
('50','268','Serviço de Informática','5'),
('51','269','Serviços Gerais','5'),
('58','276','Divulgação e comunicação (rádio, vinhetas, mídia)','5'),
('61','285','Alimentação (refeições e lanches)','2'),
('64','290','Fundo Patrimonial','8'),
('65','291','INSS / Previdência','9'),
('66','292','Taxas e Tributos','9'),
('67','293','Taxas de Cartório','9'),
('70','302','Combustível','7'),
('72','304','Passagens (rodoviárias e aéreas)','7'),
('74','306','Serviço de Motorista','7'),
('76','308','Taxas de veículo (IPVA, licenciamento, seguro)','7'),
('79','316','Internet','11'),
('80','317','Taxa de Energia','11'),
('81','318','Taxa de Água','11'),
('109','220','Repasse para Missões','1'),
('83','330','Material de Consumo','6'),
('108','219','Repasse para Caixa da Construção','1'),
('89','336','Material de construção (elétrico, hidráulico, ferragens, madeira)','6'),
('90','337','Material de expediente e gráfico','6'),
('91','338','Material de Limpeza','6'),
('92','339','Compra de bens permanentes e equipamentos','6'),
('94','341','Material de Informática','6'),
('96','343','Compra de Imóvel','6'),
('107','299','Saldo para o mês seguinte (sobra do mês)','12'),
('106','399','Ajuste de saldo (correção)','8'),
('103','320','Projeto Missionário','11'),
('104','218','Repasse para departamentos e congregações','1'),
('105','243','Auxílio Gás','4');

INSERT INTO `tb_nivel` (`idNivel`,`niv_nivel`,`niv_descricao`) VALUES
('1','1','Administrador'),
('2','2','Tesoureiro Geral'),
('3','3','Secretário Geral'),
('4','4','Tesoureiro'),
('5','5','Secretário'),
('8','8','Inativo'),
('6','6','Missões'),
('9','7','Departamento');

INSERT INTO `tb_status` (`idStatus`,`status_valor`) VALUES
('1','Ativo'),
('2','Inativo'),
('3','Disciplinado'),
('4','Mudou de Cidade'),
('5','Falecido'),
('6','Desligado');

INSERT INTO `tb_tema_config` (`chave`,`valor`) VALUES
('dem_auto_anual','1'),
('dem_auto_checado',''),
('dem_auto_dia','10'),
('dem_auto_mensal','0'),
('dem_caixas','1,2,3,7'),
('dem_detalhar','1'),
('dem_email',''),
('dem_nome','@@IGREJA_NOME_MAI@@'),
('dem_saldo_ini_2026',''),
('dem_saldo_modo','auto'),
('dem_sede','1'),
('dem_smtp_host',''),
('dem_smtp_porta','465'),
('dem_smtp_remetente','@@IGREJA_NOME_CURTO@@'),
('dem_smtp_senha',''),
('dem_smtp_usuario',''),
('telao_chave','');

INSERT INTO `tb_tipo_caixa` (`idCaixa`,`caixa_nome`,`caixa_status`) VALUES
('1','Igreja','1'),
('2','Missões','1'),
('3','EBD','1'),
('7','Fundo Patrimonial - Igreja','1'),
('11','Fundo Patrimonial - Missões','1'),
('10','Dep. Jovens','1'),
('12','Fundo Patrimonial - EBD','1');

