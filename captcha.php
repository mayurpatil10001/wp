<?php
session_start();

// Random 5 digit captcha
$captcha_code = substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZ123456789"), 0, 5);
$_SESSION['captcha'] = $captcha_code;

// Image create
$img = imagecreatetruecolor(120, 40);

// Colors
$bg_color = imagecolorallocate($img, 0, 128, 128); // teal bg
$text_color = imagecolorallocate($img, 255, 255, 255); // white text
$line_color = imagecolorallocate($img, 64, 64, 64); // grey noise

// Fill background
imagefilledrectangle($img, 0, 0, 120, 40, $bg_color);

// Add some random lines for noise
for ($i = 0; $i < 5; $i++) {
    imageline($img, 0, rand()%40, 120, rand()%40, $line_color);
}

// Add text
imagestring($img, 5, 30, 10, $captcha_code, $text_color);

// Output image
header("Content-type: image/png");
imagepng($img);
imagedestroy($img);
?>