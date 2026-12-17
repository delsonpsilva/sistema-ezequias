<?php

function getImageFace($imagem,$padrao){
	if($imagem != 0){
		list($largura, $altura) = getimagesize($imagem);
		if(($largura >= 200) && ($altura >= 200)){
			return $imagem;
		} else {
			return $padrao;
		}
	} else {
		return $padrao;
	}
}

?>