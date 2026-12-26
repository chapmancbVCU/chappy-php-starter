<?php
// Used by php console serve.  Keep these rules the same as .htaccess.
if (php_sapi_name() === 'cli-server') {
    $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

    // Only these files can be downloaded.  Everything else goes to index.php so 
    // private files such as .env, logs, and databases are never served.
    $allowed = [
        // Any file in a public directory, except hidden files and PHP
        '#^/(public|storage/app/public)/(?!.*\.(php\d*|phtml|phar|phps)$).+$#iD',
        // CSS, JavaScript, images, and fonts for the application and its packages
        '#^/(resources|vendor|node_modules)/.+\.(css|js|mjs|map|png|jpg|jpeg|gif|svg|webp|ico|woff2|woff|ttf|eot)$#D',
        // Profile images
        '#^/storage/app/private/profile_images/user_\d+/[^/]+\.(png|jpg|jpeg|gif|webp)$#iD',
        // Files that browsers and search engines look for
        '#^/(favicon\.ico|robots\.txt|sitemap\.xml)$#D',
    ];

    // Hidden files and paths with .. are never allowed.
    $isHidden = str_contains($path, '/.') || str_contains($path, '\\');
    foreach ($isHidden ? [] : $allowed as $pattern) {
        if (preg_match($pattern, $path) && is_file(__DIR__ . $path)) {
            return false; // Serve the file as-is
        }
    }
}
require __DIR__ . "/index.php";
