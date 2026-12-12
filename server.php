<?php

// Development router, selected automatically by Laravel's artisan serve command.
$publicPath = __DIR__.'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$path = $publicPath.$uri;

// Cache real public assets without booting Laravel. Private media still goes through its controllers.
$resolved = realpath($path);
$publicRoot = realpath($publicPath);
$types = ['css' => 'text/css; charset=UTF-8', 'js' => 'application/javascript; charset=UTF-8',
    'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf',
    'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp',
    'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon'];
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) && $resolved && is_file($resolved)
    && str_starts_with($resolved, $publicRoot.DIRECTORY_SEPARATOR) && isset($types[$extension])) {
    $mtime = filemtime($resolved);
    $etag = '"'.dechex($mtime).'-'.dechex(filesize($resolved)).'"';
    $longCache = str_starts_with($uri, '/fonts/') || str_starts_with($uri, '/assets/') || str_starts_with($uri, '/vendor/animations/');
    header('Content-Type: '.$types[$extension]);
    header('Cache-Control: '.($longCache ? 'public, max-age=86400' : 'public, no-cache'));
    header('X-Content-Type-Options: nosniff');
    header('ETag: '.$etag);
    header('Last-Modified: '.gmdate('D, d M Y H:i:s', $mtime).' GMT');
    $matches = array_map('trim', explode(',', $_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    if (in_array($etag, $matches, true) || in_array('W/'.$etag, $matches, true)
        || (! isset($_SERVER['HTTP_IF_NONE_MATCH']) && isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])
            && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $mtime)) {
        http_response_code(304);
        return true;
    }
    header('Content-Length: '.filesize($resolved));
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
        readfile($resolved);
    }
    return true;
}

if ($uri !== '/' && (is_file($path) || (is_dir($path) && is_file(rtrim($path, '/\\').'/index.html')))) {
    return false;
}

// PHP's development server can infer /admin/index.html as SCRIPT_NAME while
// routing /admin/dashboard/*, making Symfony incorrectly strip /admin.
// All dynamic requests enter Laravel through the actual front controller.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publicPath.'/index.php';

require $publicPath.'/index.php';
