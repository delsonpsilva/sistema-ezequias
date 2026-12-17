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
		$this->qr = @mysql_query($sql) or die (error_log("SQL: ".mysql_error()." | ".$sql) ? "<b><center>Erro ao processar. Tente novamente.</center></b>" : "");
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