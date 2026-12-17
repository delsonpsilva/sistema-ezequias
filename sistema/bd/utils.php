<?php 
if (!function_exists('Mask')) { function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
} }

function limpaCPF($valor){
 $valor = trim($valor);
 $valor = str_replace(".", "", $valor);
 $valor = str_replace(",", "", $valor);
 $valor = str_replace("-", "", $valor);
 $valor = str_replace("/", "", $valor);
 return $valor;
}

function ValidaDate($data, $formato = 'Y-m-d'){
  $validarData = DateTime::createFromFormat($formato, $data);
  $result = $validarData && $validarData->format($formato) == $data;
  if($result == 1){
    return true;
  }else{
    return false;
  }
}

function FormatDate($data){
  return date("d/m/Y", strtotime($data));
}

function FormatDateTime($data){
  return date("d/m/Y H:i", strtotime($data));
}

function ValidarData($data, $formato){
  $validarData = DateTime::createFromFormat('Y-m-d', $data);
  if($validarData->format('$formato') === $data){
    return true;
  }else{
    return false;
  }
}

function VarSanitize($var){
  return filter_var(addslashes($var), FILTER_SANITIZE_FULL_SPECIAL_CHARS);
}

function Numero2Decimais($number){
  return number_format($number, 2, ',','.');
}

function rand_color() {
  return '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT);
}
?>