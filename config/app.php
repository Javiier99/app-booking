<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');

return [
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
    'url' => $_ENV['APP_URL'] ?? '',
    'admin_path' => $_ENV['ADMIN_PATH'] ?? '/panel-ejemplo-cambiar',
];