<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class EmpresaModelo
{
    public function obtener(PDO $pdo): array
    {
        $consulta = $pdo->prepare(
            'SELECT nombre, nif, email, telefono, whatsapp, direccion, logo
             FROM empresa
             ORDER BY id_empresa ASC
             LIMIT 1'
        );
        $consulta->execute();
        $empresa = $consulta->fetch();

        if (!is_array($empresa)) {
            return [
                'nombre' => 'MDR Nails',
                'nif' => '',
                'email' => '',
                'telefono' => '',
                'whatsapp' => '',
                'direccion' => '',
                'logo' => 'logo.png',
            ];
        }

        return $empresa;
    }
}
