<?php
namespace App\Models;

use MongoDB\Client;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

class CitaModel {

    private $citasCollection;
    private $usuariosCollection;

    public function __construct() {
        $client = new Client("mongodb://localhost:27017");
        $db = $client->PW2_Proyecto;

        $this->citasCollection = $db->Citas;
        $this->usuariosCollection = $db->Usuarios;
    }

    // =====================================
    // OBTENER ESPECIALISTAS
    // =====================================

    public function obtenerEspecialistas(): array {

        $cursor = $this->usuariosCollection->find([
            'rol' => '1'
        ]);

        $especialistas = [];

        foreach ($cursor as $doc) {
            $especialistas[] = $doc;
        }

        return $especialistas;
    }

    // =====================================
    // OBTENER ESPECIALISTA POR ID
    // =====================================

    public function obtenerEspecialistaPorId(string $id) {

        try {
            if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
                return null;
            }

            return $this->usuariosCollection->findOne([
                '_id' => new ObjectId($id),
                'rol' => '1'
            ]);

        } catch (\Throwable $e) {
            return null;
        }
    }

    // =====================================
    // VERIFICAR HORARIO OCUPADO
    // =====================================
public function horarioOcupado(
    string $especialistaId,
    string $fecha,
    string $hora,
    ?string $excluirCitaId = null
): bool {

    $filtro = [
        'especialista_id' => $especialistaId,
        'fecha' => $fecha,
        'hora' => $hora,
        'estado' => 'Pendiente'
    ];

    if ($excluirCitaId !== null) {
        try {
            $filtro['_id'] = [
                '$ne' => new ObjectId($excluirCitaId)
            ];
        } catch (\Throwable $e) {
            return true;
        }
    }

    return $this->citasCollection->findOne($filtro) !== null;
}

    // =====================================
    // OBTENER HORARIOS OCUPADOS
    // =====================================

public function obtenerHorariosOcupados(
    string $especialistaId,
    string $fecha,
    ?string $excluirCitaId = null
): array {

    $filtro = [
        'especialista_id' => $especialistaId,
        'fecha' => $fecha,
        'estado' => 'Pendiente'
    ];

    if ($excluirCitaId !== null) {
        try {
            $filtro['_id'] = [
                '$ne' => new ObjectId($excluirCitaId)
            ];
        } catch (\Throwable $e) {
            return [];
        }
    }

    $cursor = $this->citasCollection->find(
        $filtro,
        [
            'projection' => [
                'hora' => 1
            ]
        ]
    );

    $horarios = [];

    foreach ($cursor as $cita) {
        if (!empty($cita['hora'])) {
            $horarios[] = (string) $cita['hora'];
        }
    }

    return $horarios;
}

    // =====================================
    // REGISTRAR CITA
    // =====================================

    public function crearCita(array $datos): bool {

        $datos['creado_en'] = new UTCDateTime();

        $resultado = $this->citasCollection->insertOne($datos);

        return $resultado->getInsertedCount() === 1;
    }

    // =====================================
    // OBTENER CITA POR ID Y PROPIETARIO
    // =====================================

    public function obtenerCitaPorId(
        string $id,
        string $clienteId
    ) {

        try {
            if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
                return null;
            }

            return $this->citasCollection->findOne([
                '_id' => new ObjectId($id),
                'cliente_id' => $clienteId
            ]);

        } catch (\Throwable $e) {
            return null;
        }
    }

    // =====================================
    // MODIFICAR CITA
    // =====================================

    public function actualizarCita(
        string $id,
        string $clienteId,
        array $datos
    ): bool {

        try {
            if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
                return false;
            }

            $resultado = $this->citasCollection->updateOne(
                [
                    '_id' => new ObjectId($id),
                    'cliente_id' => $clienteId,
                    'estado' => 'Pendiente'
                ],
                [
                    '$set' => $datos
                ]
            );

            return $resultado->getMatchedCount() === 1;

        } catch (\Throwable $e) {
            return false;
        }
    }

    // =====================================
    // CANCELAR CITA
    // =====================================

    public function cancelarCita(
        string $id,
        string $clienteId
    ): bool {

        try {
            if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
                return false;
            }

            $resultado = $this->citasCollection->updateOne(
                [
                    '_id' => new ObjectId($id),
                    'cliente_id' => $clienteId,
                    'estado' => 'Pendiente'
                ],
                [
                    '$set' => [
                        'estado' => 'Cancelada'
                    ]
                ]
            );

            return $resultado->getMatchedCount() === 1;

        } catch (\Throwable $e) {
            return false;
        }
    }

    // =====================================
    // OBTENER CITAS DEL MES
    // =====================================

    public function obtenerCitasPorMes(
        string $anioMes,
        ?string $usuarioId = null,
        ?string $rol = null
    ): array {

        $filtro = [
            'fecha' => [
                '$regex' => '^' . preg_quote($anioMes, '/')
            ]
        ];

        if ($rol === '0' && $usuarioId) {

            $filtro['cliente_id'] = $usuarioId;

        } elseif ($rol === '1' && $usuarioId) {

            $filtro['especialista_id'] = $usuarioId;

        }

        $cursor = $this->citasCollection->find(
            $filtro,
            [
                'sort' => [
                    'fecha' => 1,
                    'hora' => 1
                ]
            ]
        );

        $citas = [];

        foreach ($cursor as $cita) {
            $citas[] = $cita;
        }

        return $citas;
    }
}
