<?php
// Development router only. Hostinger uses public_html/.htaccess instead.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
require_once __DIR__ . '/../private/site-pages.php';
$pageRoute = site_public_page_route((string)$path);
if ($pageRoute !== null) {
    require __DIR__ . ($pageRoute['contact'] ? '/../public_html/contact.php' : '/../public_html/index.php');
    return true;
}
if ($path === '/admin' || $path === '/admin/') { require __DIR__ . '/../public_html/admin/index.php'; return true; }
if ($path === '/ocpeptideus.org.html') { require __DIR__ . '/../public_html/index.php'; return true; }
if ($path === '/') { require __DIR__ . '/../public_html/index.php'; return true; }
$public = realpath(__DIR__ . '/../public_html');
$file = realpath($public . rawurldecode($path));
if ($file && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file)) { return false; }
http_response_code(404);
echo 'Not found';
return true;
