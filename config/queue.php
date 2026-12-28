<?php

use Core\Lib\Utilities\Env;

return [
    'driver' => Env::get('QUEUE_DRIVER', 'database'),
    'max_attempts' => Env::get('MAX_ATTEMPTS', 3),
    // Times a job is started again after its worker is killed
    'max_interruptions' => Env::get('MAX_INTERRUPTIONS', 3),
    'database' => [],

    'redis' => [
        'host' => Env::get('REDIS_HOST', '127.0.0.1'),
        'port' => Env::get('REDIS_PORT', '6379')
    ],
];