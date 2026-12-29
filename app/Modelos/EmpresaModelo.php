<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class EmpresaModelo
{
    public function obtener(PDO $pdo): array
    {
        $consulta = $pdo->prepare(
            'SELECT id_empresa, nombre, nif, email, telefono, whatsapp, direccion, logo
             FROM empresa
             ORDER BY id_empresa ASC
             LIMIT 1'
        );
        $consulta->execute();
        $empresa = $consulta->fetch();

        if (!is_array($empresa)) {
            return [
                'id_empresa' => 0,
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

    public function actualizar(PDO $pdo, int $idEmpresa, array $datos): void
    {
        $consulta = $pdo->prepare(
            'UPDATE empresa
             SET nombre = :nombre,
                 nif = :nif,
                 email = :email,
                 telefono = :telefono,
                 whatsapp = :whatsapp,
                 direccion = :direccion,
                 logo = :logo
             WHERE id_empresa = :id_empresa'
        );
        $consulta->execute([
            'nombre' => $datos['nombre'],
            'nif' => $datos['nif'],
            'email' => $datos['email'],
            'telefono' => $datos['telefono'],
            'whatsapp' => $datos['whatsapp'],
            'direccion' => $datos['direccion'],
            'logo' => $datos['logo'],
            'id_empresa' => $idEmpresa,
        ]);
    }
}
