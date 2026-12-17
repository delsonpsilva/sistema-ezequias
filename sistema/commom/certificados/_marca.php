<?php
// Gera a marca d'água do certificado (logo clareado sobre o fundo creme do modelo).
$dir = dirname(dirname(__DIR__)) . '/img/commom';
$src = $dir . '/logo.png';
$dst = $dir . '/logo-wm.png';
if (!is_file($src)) { echo "sem logo.png\n"; exit; }
$im = @imagecreatefrompng($src);
if (!$im) { echo "nao consegui ler o logo\n"; exit; }
$w = imagesx($im); $h = imagesy($im);
$nw = 900; $nh = (int)round($h * $nw / $w);
$out = imagecreatetruecolor($nw, $nh);
$creme = imagecolorallocate($out, 253, 251, 246);
imagefilledrectangle($out, 0, 0, $nw, $nh, $creme);
imagealphablending($out, true);
imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
// clareia: mistura cada pixel com o creme, deixando ~12% da cor
imagealphablending($out, false);
for ($y = 0; $y < $nh; $y++) {
    for ($x = 0; $x < $nw; $x++) {
        $c = imagecolorat($out, $x, $y);
        $r = (int)(((($c >> 16) & 0xFF) * 0.12) + 253 * 0.88);
        $g = (int)(((($c >> 8) & 0xFF) * 0.12) + 251 * 0.88);
        $b = (int)((($c & 0xFF) * 0.12) + 246 * 0.88);
        imagesetpixel($out, $x, $y, ($r << 16) | ($g << 8) | $b);
    }
}
imagepng($out, $dst);
@chmod($dst, 0644);
echo "marca d'agua gerada\n";
@unlink(__FILE__); // some sozinho depois de rodar
