<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');

return [
    'env' => $_ENV['APP_ENV'] ?? 'local',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL),
    'url' => $_ENV['APP_URL'] ?? '',
    'admin_path' => $_ENV['ADMIN_PATH'] ?? '/panel-ejemplo-cambiar',
    'mail_address' => $_ENV['MAIL_ADDRESS'] ?? '',
    'mail_pass' => $_ENV['MAIL_PASS'] ?? '',
    'mail_host' => $_ENV['MAIL_HOST'] ?? '',
    'mail_port' => $_ENV['MAIL_PORT'] ?? '',
    'mail_from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'MDR Nails',
];
