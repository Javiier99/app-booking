<?php

declare(strict_types=1);

return [
    'GET' => [
        '/' => [App\Controladores\ReservaControlador::class, 'mostrar'],
        '/gracias' => [App\Controladores\ReservaControlador::class, 'gracias'],
        '/disponibilidad/dias' => [App\Controladores\ReservaControlador::class, 'diasDisponibles'],
        '/disponibilidad/horas' => [App\Controladores\ReservaControlador::class, 'horasDisponibles'],
        '/recuperar-contrasena' => [App\Controladores\RecuperacionControlador::class, 'mostrarSolicitud'],
        '/nueva-contrasena' => [App\Controladores\RecuperacionControlador::class, 'mostrarRestablecer'],
        '/invitacion' => [App\Controladores\InvitacionControlador::class, 'mostrar'],
    ],
    'POST' => [
        '/reservar' => [App\Controladores\ReservaControlador::class, 'guardar'],
        '/recuperar-contrasena' => [App\Controladores\RecuperacionControlador::class, 'procesarSolicitud'],
        '/nueva-contrasena' => [App\Controladores\RecuperacionControlador::class, 'procesarRestablecer'],
        '/invitacion' => [App\Controladores\InvitacionControlador::class, 'procesar'],
    ],
];
