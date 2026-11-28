<?php

// The backup service runs this helper as the app's deploy user.
try {
    $root = $argv[1];
    chdir($root);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $config = $app['db']->connection()->getConfig();
    $keys = array_flip(['driver', 'database', 'host', 'port', 'unix_socket']);

    echo json_encode(array_intersect_key($config, $keys), JSON_THROW_ON_ERROR);
} catch (Throwable) {
    fwrite(STDERR, "Konfigurasi database Laravel tidak dapat dibaca.\n");
    exit(1);
}
