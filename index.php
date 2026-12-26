<?php
declare(strict_types=1);
// Hostinger's automatic Git deployment publishes only this gateway. The actual
// Laravel runtime (including vendor, private config, keys and assets) is staged
// in the sibling private release directory, never read from the checkout.
$release = realpath(dirname(__DIR__).'/jh-site-manager/current');
if ($release === false || !is_file($release.'/public/index.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store');
    echo 'JH Site Manager is awaiting private release activation.';
    exit;
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$static = is_string($path) && (preg_match('#^/build/assets/[A-Za-z0-9_.-]+$#D',$path) === 1 || in_array($path,['/favicon.ico','/favicon.svg','/apple-touch-icon.png','/robots.txt'],true));
if ($static) {
    $file = realpath($release.'/public'.$path);
    $root = realpath($release.'/public');
    if ($file === false || $root === false || !str_starts_with($file,$root.DIRECTORY_SEPARATOR) || !is_file($file)) {
        http_response_code(404); exit;
    }
    $mime = ['js'=>'text/javascript; charset=UTF-8','css'=>'text/css; charset=UTF-8','svg'=>'image/svg+xml','png'=>'image/png','ico'=>'image/x-icon','txt'=>'text/plain; charset=UTF-8','woff2'=>'font/woff2','woff'=>'font/woff','webp'=>'image/webp','jpg'=>'image/jpeg','jpeg'=>'image/jpeg'];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!isset($mime[$ext])) {http_response_code(404); exit;}
    header('Content-Type: '.$mime[$ext]);header('X-Content-Type-Options: nosniff');
    header('Cache-Control: '.(str_starts_with($path,'/build/assets/')?'public, max-age=31536000, immutable':'public, max-age=3600'));
    header('Content-Length: '.filesize($file));
    if (($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD') readfile($file);
    exit;
}
require $release.'/public/index.php';
