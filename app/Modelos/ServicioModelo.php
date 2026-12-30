<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class ServicioModelo
{
    public function listarTodos(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_servicio, nombre, descripcion, precio, duracion_minutos, activo, orden
             FROM servicios
             ORDER BY orden ASC, id_servicio ASC'
        );

        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function buscarPorId(PDO $pdo, int $idServicio): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_servicio, nombre, descripcion, precio, duracion_minutos, activo, orden
             FROM servicios
             WHERE id_servicio = :id_servicio
             LIMIT 1'
        );
        $consulta->execute(['id_servicio' => $idServicio]);
        $fila = $consulta->fetch();

        return is_array($fila) ? $fila : null;
    }

    public function existeNombre(PDO $pdo, string $nombre, ?int $excluirId = null): bool
    {
        $sql = 'SELECT id_servicio FROM servicios WHERE nombre = :nombre';
        $params = ['nombre' => $nombre];
        if ($excluirId !== null) {
            $sql .= ' AND id_servicio <> :id_excluir';
            $params['id_excluir'] = $excluirId;
        }
        $sql .= ' LIMIT 1';

        $consulta = $pdo->prepare($sql);
        $consulta->execute($params);

        return is_array($consulta->fetch());
    }

    public function siguienteOrden(PDO $pdo): int
    {
        $consulta = $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM servicios');
        $fila = $consulta->fetch();
        $siguiente = is_array($fila) ? (int) ($fila['siguiente'] ?? 1) : 1;
        return $siguiente > 0 ? $siguiente : 1;
    }

    public function crear(PDO $pdo, array $datos): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO servicios (nombre, descripcion, precio, duracion_minutos, activo, orden)
             VALUES (:nombre, :descripcion, :precio, :duracion_minutos, :activo, :orden)'
        );
        $consulta->execute([
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'],
            'precio' => $datos['precio'],
            'duracion_minutos' => $datos['duracion_minutos'],
            'activo' => $datos['activo'],
            'orden' => $datos['orden'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function actualizar(PDO $pdo, int $idServicio, array $datos): void
    {
        $consulta = $pdo->prepare(
            'UPDATE servicios
             SET nombre = :nombre,
                 descripcion = :descripcion,
                 precio = :precio,
                 duracion_minutos = :duracion_minutos,
                 activo = :activo
             WHERE id_servicio = :id_servicio'
        );
        $consulta->execute([
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'],
            'precio' => $datos['precio'],
            'duracion_minutos' => $datos['duracion_minutos'],
            'activo' => $datos['activo'],
            'id_servicio' => $idServicio,
        ]);
    }

    public function mover(PDO $pdo, int $idServicio, string $direccion): bool
    {
        $direccion = $direccion === 'subir' ? 'subir' : ($direccion === 'bajar' ? 'bajar' : '');
        if ($direccion === '') {
            return false;
        }

        $pdo->beginTransaction();
        try {
            $servicios = $this->listarTodosBloqueado($pdo);
            $indice = null;
            foreach ($servicios as $i => $servicio) {
                if ((int) $servicio['id_servicio'] === $idServicio) {
                    $indice = $i;
                    break;
                }
            }

            if ($indice === null) {
                $pdo->rollBack();
                return false;
            }

            $indiceVecino = $direccion === 'subir' ? $indice - 1 : $indice + 1;
            if (!isset($servicios[$indiceVecino])) {
                $pdo->rollBack();
                return false;
            }

            $actual = $servicios[$indice];
            $vecino = $servicios[$indiceVecino];

            $ordenActual = (int) $actual['orden'];
            $ordenVecino = (int) $vecino['orden'];

            if ($ordenActual === $ordenVecino) {
                // Normalizar para evitar empates
                $this->normalizarOrdenes($pdo, $servicios);
                $servicios = $this->listarTodosBloqueado($pdo);
                foreach ($servicios as $i => $servicio) {
                    if ((int) $servicio['id_servicio'] === $idServicio) {
                        $indice = $i;
                        break;
                    }
                }
                $indiceVecino = $direccion === 'subir' ? $indice - 1 : $indice + 1;
                if (!isset($servicios[$indiceVecino])) {
                    $pdo->rollBack();
                    return false;
                }
                $actual = $servicios[$indice];
                $vecino = $servicios[$indiceVecino];
                $ordenActual = (int) $actual['orden'];
                $ordenVecino = (int) $vecino['orden'];
            }

            $this->actualizarOrden($pdo, (int) $actual['id_servicio'], $ordenVecino);
            $this->actualizarOrden($pdo, (int) $vecino['id_servicio'], $ordenActual);

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function listarTodosBloqueado(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_servicio, nombre, descripcion, precio, duracion_minutos, activo, orden
             FROM servicios
             ORDER BY orden ASC, id_servicio ASC
             FOR UPDATE'
        );
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    private function actualizarOrden(PDO $pdo, int $idServicio, int $orden): void
    {
        $consulta = $pdo->prepare('UPDATE servicios SET orden = :orden WHERE id_servicio = :id_servicio');
        $consulta->execute(['orden' => $orden, 'id_servicio' => $idServicio]);
    }

    private function normalizarOrdenes(PDO $pdo, array $servicios): void
    {
        $orden = 1;
        foreach ($servicios as $servicio) {
            $this->actualizarOrden($pdo, (int) $servicio['id_servicio'], $orden);
            $orden++;
        }
    }
}
