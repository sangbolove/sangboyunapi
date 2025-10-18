<?php

declare(strict_types=1);

session_start();

if (!extension_loaded('gd')) {
    http_response_code(500);
    echo 'GD extension is required to render the captcha.';
    exit;
}

$code = generateCaptchaCode(5);
$_SESSION['captcha_code'] = $code;

$width = 160;
$height = 50;
$image = imagecreatetruecolor($width, $height);

$backgroundColor = imagecolorallocate($image, 243, 244, 246);
$noiseColor = imagecolorallocate($image, 209, 213, 219);
$textColor = imagecolorallocate($image, 31, 41, 55);

imagefill($image, 0, 0, $backgroundColor);

addNoise($image, $width, $height, $noiseColor);
renderCaptchaText($image, $code, $textColor, $width, $height);

header('Content-Type: image/png');
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

imagepng($image);
imagedestroy($image);
exit;

function generateCaptchaCode(int $length): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIndex = strlen($characters) - 1;
    $code = '';

    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[random_int(0, $maxIndex)];
    }

    return $code;
}

function addNoise($image, int $width, int $height, $color): void
{
    for ($i = 0; $i < 8; $i++) {
        imageline(
            $image,
            random_int(0, $width),
            random_int(0, $height),
            random_int(0, $width),
            random_int(0, $height),
            $color
        );
    }

    for ($i = 0; $i < 150; $i++) {
        imagesetpixel($image, random_int(0, $width), random_int(0, $height), $color);
    }
}

function renderCaptchaText($image, string $code, $color, int $width, int $height): void
{
    $font = 5;
    $textWidth = imagefontwidth($font) * strlen($code);
    $textHeight = imagefontheight($font);
    $x = (int) (($width - $textWidth) / 2);
    $y = (int) (($height - $textHeight) / 2);

    imagestring($image, $font, $x, $y, $code, $color);
}
