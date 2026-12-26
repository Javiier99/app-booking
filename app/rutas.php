<?php

declare(strict_types=1);

return [
    'GET' => [
        '/' => [App\Controladores\PaginasControlador::class, 'inicio'],
        '/recuperar-contrasena' => [App\Controladores\RecuperacionControlador::class, 'mostrarSolicitud'],
        '/nueva-contrasena' => [App\Controladores\RecuperacionControlador::class, 'mostrarRestablecer'],
        '/invitacion' => [App\Controladores\InvitacionControlador::class, 'mostrar'],
    ],
    'POST' => [
        '/recuperar-contrasena' => [App\Controladores\RecuperacionControlador::class, 'procesarSolicitud'],
        '/nueva-contrasena' => [App\Controladores\RecuperacionControlador::class, 'procesarRestablecer'],
        '/invitacion' => [App\Controladores\InvitacionControlador::class, 'procesar'],
    ],
];
