<?php

class Upload{
	private $arquivo;
	private $altura;
	private $largura;
	private $pasta;
	private $id;
	private $cont_inicio;

	function __construct($arquivo = NULL, $pasta = '', $altura = 0, $largura = 0 , $id = '', $cont_inicio = ''){
		$this->arquivo = $arquivo;
		$this->altura = $altura;
		$this->largura = $largura;
		$this->pasta = $pasta;
		$this->id = $id;
		$this->cont_inicio = $cont_inicio;
	}

	private function getExtensao($name){
	//retorna a extensao da imagem
		$arr = explode('.', $name);
		return $extensao = strtolower(end($arr));
	}

	private function ehImagem($extensao){
		$extensoes = array('gif', 'jpeg', 'jpg', 'png');	// extensoes permitidas
		if (in_array($extensao, $extensoes))
			return true;
	}

	//largura, altura, tipo, localizacao da imagem original
	private function redimensionar($imgLarg, $imgAlt, $tipo, $img_localizacao){ //descobrir novo tamanho sem perder a proporcao 
		if ( $imgLarg > $imgAlt ){
			$novaLarg = $this->largura;
			$novaAlt = round( ($novaLarg / $imgLarg) * $imgAlt );
		}

		if ( $imgAlt > $imgLarg ){
			$novaAlt = $this->altura;
			$novaLarg = round( ($novaAlt / $imgAlt) * $imgLarg );
		}

		if($imgAlt == $imgLarg){
			$novaAlt = max($this->largura, $this->altura); //redimencionar a imagem
			$novaLarg = $novaAlt;
		}

		//cria uma nova imagem com o novo tamanho
		$novaimagem = imagecreatetruecolor($novaLarg, $novaAlt);

		switch ($tipo){
			case 1:	// gif
				$origem = imagecreatefromgif($img_localizacao);
				imagecopyresampled($novaimagem, $origem, 0, 0, 0, 0, $novaLarg, $novaAlt, $imgLarg, $imgAlt);
				imagegif($novaimagem, $img_localizacao);
			break;
			case 2:	// jpg
				$origem = imagecreatefromjpeg($img_localizacao);
				imagecopyresampled($novaimagem, $origem, 0, 0, 0, 0, $novaLarg, $novaAlt, $imgLarg, $imgAlt);
				imagejpeg($novaimagem, $img_localizacao);
			break;
			case 3:	// png
				$origem = imagecreatefrompng($img_localizacao);
				imagecopyresampled($novaimagem, $origem, 0, 0, 0, 0, $novaLarg, $novaAlt, $imgLarg, $imgAlt);
				imagepng($novaimagem, $img_localizacao);
			break;
		}
		//destroi as imagens criadas
		imagedestroy($novaimagem);
		imagedestroy($origem);
	}

	public function salvar(){
		$num = count(array_filter($this->arquivo['name']));
		$arquivos = array();
		for( $i = 0; $i < $num; $i++){
			$extensao = $this->getExtensao($this->arquivo['name'][$i]);
			if (!$this->ehImagem($extensao) || @getimagesize($this->arquivo["tmp_name"][$i]) === false) { continue; }
			//gera um nome unico para a imagem em funcao do tempo
			$novo_nome = time() . $i . '.' . $extensao;
			//$id = "_".$this->id."_";
			//if(!strcmp($id,"__")) $id = "";
			//$novo_nome = "img".$id."".$this->cont_inicio.".".$extensao;
			//localizacao do arquivo
			$destino = $this->pasta . $novo_nome;
			//move o arquivo
			if (!move_uploaded_file($this->arquivo['tmp_name'][$i], $destino)){
				if ($this->arquivo[$i]['error'] == 1)
					return "Tamanho excede o permitido";
				else
					return "Erro " . $this->arquivo['error'][$i];
			}else{
				$arquivos[] = $destino;
			}

			if ($this->ehImagem($extensao) && ($this->largura != 0 && $this->altura != 0)){
				//pega a largura, altura, tipo e atributo da imagem
				list($largura, $altura, $tipo, $atributo) = getimagesize($destino);
				// testa se é preciso redimensionar a imagem
				if(($largura > $this->largura) || ($altura > $this->altura))
					$this->redimensionar($largura, $altura, $tipo, $destino);
			}
			//++$this->cont_inicio;
		}
		//var_dump($arquivos);
		return $arquivos;
	}

	public function apagar($caminho_arquivo){//apaga um arquivo, definido o caminho dele
		$caminho_arquivo;
		if(!unlink($caminho_arquivo)){
			echo "O arquivo ".$caminho_arquivo." não pode ser deletado!";
		}else{
			return true;
		}
	}

	function corta_string($string,$str){//corta a $string apartir da 1 ocorrencia de $str
		return substr($string, (strpos($string,$str)+strlen($str)), strlen($string));
	}

}

?>
