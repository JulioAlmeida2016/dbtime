<?php

// Keep the Laravel application and .env outside the public document root.
$applicationEntry = dirname(__DIR__).'/bdtime/public/index.php';
if (! is_file($applicationEntry)) {
    $applicationEntry = dirname(__DIR__, 2).'/bdtime/public/index.php';
}

if (! is_file($applicationEntry)) {
    error_log('BDTime Laravel entry point was not found in the expected locations.');
    http_response_code(500);
    exit('Application entry point not found.');
}

require $applicationEntry;
