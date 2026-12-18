<?php
/*************************************************************************************
**	CLASSE EM PHP QUE FAZ A CONEXÃO COM O BANCO DE DADOS MYSQL VERSÃO 1.0
**************************************************************************************/
include_once('mysql2i.class.php');
// Compatibilidade com o servidor novo (PHP 8 + MariaDB): erro de SQL volta a ser tratado pelo sistema, como na hospedagem antiga
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
abstract class mySqlConn{

	protected $host, $user, $pass, $dba, $conn, $sql, $qr, $data, $status, $totalFields, $error;

	//método que incializa automaticamente as variáaveis de conexão
	/*public function __construct(){
		$this->host = defined('SERVER') ? SERVER : 'localhost';
		$this->user = defined('USER') ? USER : '';
		$this->pass = defined('PASSWORD') ? PASSWORD : '';
		$this->dba = defined('DBNAME') ? DBNAME : '';
		self::connect(); // executa o método de conexão automaticamente ao herdar a classe
		mysql_set_charset('utf8');
	}*/

	public function __construct(){
		$this->host = defined('SERVER') ? SERVER : 'localhost';
		$this->user = defined('USER') ? USER : '';
		$this->pass = defined('PASSWORD') ? PASSWORD : '';
		$this->dba = defined('DBNAME') ? DBNAME : '';
		self::connect(); 
		mysql_set_charset('utf8');
	}


	//método utilizando para efetuar a conexão com o banco de dados
	protected function connect(){
		$this->conn = @mysql_connect($this->host, $this->user, $this->pass) or die
		("<b><center>Erro ao acessar banco de dados </b></center><br />".mysql_error());
		$this->dba = @mysql_select_db($this->dba) or die
		("<b><center>Erro ao selecionar banco de dados: </b></center><br />".mysql_error());
		@mysql_query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'"); // mesmo modo da hospedagem antiga
	}
	// metodo utilizando para executar comandos SQL
	protected function execSQL($sql){
		$this->qr = @mysql_query($sql);
		if ($this->qr === false) {
			$erro = mysql_error();
			error_log("SQL: " . $erro . " | " . $sql);
			// diário de falhas: guarda o essencial para o pastor e para quem dá suporte
			@include_once(__DIR__ . '/../_ezequias/diario.php');
			if (function_exists('ez_anotar_falha')) ez_anotar_falha($sql, $erro);
			die('<div style="font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;max-width:460px;margin:60px auto;'
			  . 'background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:26px;color:#1f2937;line-height:1.55">'
			  . '<b style="font-size:17px">Não consegui gravar agora</b>'
			  . '<p style="color:#4b5563">Nada foi perdido: volte, confira os campos e tente outra vez.</p>'
			  . '<p style="color:#6b7280;font-size:13px">A falha ficou registrada. O pastor pode vê-la em '
			  . 'Administração &rarr; Falhas do sistema.</p>'
			  . '<a href="javascript:history.back()" style="color:#4f46e5;font-weight:600;text-decoration:none">&larr; Voltar</a></div>');
		}
		return $this->qr;
	}

	// método que executa e lista dados do banco de dados
	protected function listQr($qr){
		$this->data = @mysql_fetch_assoc($qr);
		return $this->data;
	}

	// método que lista a quantidade de dados encontrados no query
	protected function countData($qr){
		$this->totalFields = mysql_num_rows($qr);
		return $this->totalFields;
	}
}
?>