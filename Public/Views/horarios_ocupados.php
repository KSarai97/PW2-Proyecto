
<?php

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Models\CitaModel;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión no válida']);
    exit();
}

$especialistaId = trim($_GET['especialista_id'] ?? '');
$fecha = trim($_GET['fecha'] ?? '');
$idCita = trim($_GET['id_cita'] ?? '');

if (
    !preg_match('/^[a-fA-F0-9]{24}$/', $especialistaId) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)
) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos no válidos']);
    exit();
}

$fechaObjeto = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $fecha
);

if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
    http_response_code(400);
    echo json_encode(['error' => 'Fecha no válida']);
    exit();
}

$modelo = new CitaModel();

// Verificar que el especialista exista.
$especialista = $modelo->obtenerEspecialistaPorId(
    $especialistaId
);

if (!$especialista) {
    http_response_code(400);
    echo json_encode(['error' => 'Especialista no válido']);
    exit();
}

$idExcluir = null;

// Excluir la cita actual cuando se está modificando.
if ($idCita !== '') {

    $cita = $modelo->obtenerCitaPorId(
        $idCita,
        (string) $_SESSION['id']
    );

    if ($cita && ($cita['estado'] ?? '') === 'Pendiente') {
        $idExcluir = $idCita;
    }
}

$horarios = $modelo->obtenerHorariosOcupados(
    $especialistaId,
    $fecha,
    $idExcluir
);

echo json_encode([
    'horarios' => $horarios
]);
