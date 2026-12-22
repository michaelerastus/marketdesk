<?php
// Safe, idempotent local setup. Does not print keys or overwrite configuration.
$file = dirname(__DIR__).'/.env';
if (! is_file($file)) {
    $template = file_get_contents(dirname(__DIR__).'/.env.example');
    $content = str_replace(
        ["APP_KEY=\n","MARKETDESK_ADMIN_TOKEN=\n"],
        ["APP_KEY=base64:".base64_encode(random_bytes(32))."\n","MARKETDESK_ADMIN_TOKEN=".bin2hex(random_bytes(32))."\n"],
        $template
    );
    $handle = fopen($file, 'x');
    if ($handle === false) { exit(1); }
    chmod($file, 0600);
    fwrite($handle,$content);
    fclose($handle);
    echo "Created .env. Add the merchant key from Atlas Payments before checking out.\n";
} else {
    echo "Kept existing .env.\n";
}
