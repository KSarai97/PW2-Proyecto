<?php
namespace App\Controllers;

use App\Models\CitaModel;

class CitaController {

    private function asegurarSesion(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function formatearEspecialista($doc): array {

        $nombreCompleto = trim(
            (string) ($doc['nombre'] ?? '') . ' ' .
            (string) ($doc['apellido_paterno'] ?? '') . ' ' .
            (string) ($doc['apellido_materno'] ?? '')
        );

        return [
            'id' => (string) $doc['_id'],
            'nombre_completo' => $nombreCompleto !== ''
                ? $nombreCompleto
                : (string) ($doc['usuario'] ?? 'Especialista'),
            'especialidad' => (string) ($doc['especialidad'] ?? 'Psicología Clínica'),
            'horarios' => (string) ($doc['horarios'] ?? ''),
            'dias_semana' => (string) ($doc['dias_semana'] ?? ''),
            'hora_inicio' => (string) ($doc['hora_inicio'] ?? ''),
            'hora_fin' => (string) ($doc['hora_fin'] ?? ''),
            'modalidad' => (string) ($doc['modalidad'] ?? 'Presencial y En línea')
        ];
    }

    private function verificarSesion(): void {

        $this->asegurarSesion();

        if (empty($_SESSION['correo']) || empty($_SESSION['id'])) {
            header("Location: login.html");
            exit();
        }
    }

    private function redirigirError(string $tipo): void {

        $_SESSION['datosError'] = [
            'fecha' => $_POST['fecha'] ?? '',
            'hora' => $_POST['hora'] ?? '',
            'id_especialista' => $_POST['id_especialista'] ?? '',
            'modalidad' => $_POST['modalidad'] ?? '',
            'motivo' => $_POST['motivo'] ?? ''
        ];

        $idCita = $_POST['id_cita'] ?? '';

        $url = 'citas.php?error=' . urlencode($tipo);

        if (preg_match('/^[a-fA-F0-9]{24}$/', $idCita)) {
            $url .= '&id=' . urlencode($idCita);
        }

        header("Location: " . $url);
        exit();
    }

    // =====================================
    // CARGAR FORMULARIO DE CITA
    // =====================================

    public function cargarFormularioCita(): array {

        $this->verificarSesion();

        $modelo = new CitaModel();

        $docs = $modelo->obtenerEspecialistas();

        $especialistas = [];

        foreach ($docs as $doc) {
            $especialistas[] = $this->formatearEspecialista($doc);
        }

        $citaEditar = null;

        if (!empty($_GET['id'])) {

            $citaEditar = $modelo->obtenerCitaPorId(
                $_GET['id'],
                (string) $_SESSION['id']
            );

            if (!$citaEditar || ($citaEditar['estado'] ?? '') !== 'Pendiente') {
                header("Location: calendario.php?error=cita");
                exit();
            }
        }

        $datosError = $_SESSION['datosError'] ?? [];

        unset($_SESSION['datosError']);

        return [
            'especialistas' => $especialistas,
            'citaEditar' => $citaEditar,
            'datosError' => $datosError,
            'especialistaSeleccionado' =>
                $datosError['id_especialista']
                ?? ($citaEditar['especialista_id'] ?? ($_GET['especialista_id'] ?? '')),
            'fechaSeleccionada' =>
                $datosError['fecha'] ?? ($citaEditar['fecha'] ?? ''),
            'horaSeleccionada' =>
                $datosError['hora'] ?? ($citaEditar['hora'] ?? ''),
            'modalidadSeleccionada' =>
                $datosError['modalidad'] ?? ($citaEditar['modalidad'] ?? 'Presencial'),
            'motivoSeleccionado' =>
                $datosError['motivo'] ?? ($citaEditar['motivo'] ?? ''),
            'mensajeError' => $_GET['error'] ?? ''
        ];
    }

    // =====================================
    // CREAR O MODIFICAR CITA
    // =====================================

    public function crearCita(): void {

        $this->verificarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: citas.php");
            exit();
        }

        $especialistaId = trim($_POST['id_especialista'] ?? '');
        $modalidad = trim($_POST['modalidad'] ?? '');
        $fecha = trim($_POST['fecha'] ?? '');
        $hora = trim($_POST['hora'] ?? '');
        $motivo = trim($_POST['motivo'] ?? '');
        $idCita = trim($_POST['id_cita'] ?? '');

        // Validar campos obligatorios.

        if (
            $especialistaId === '' ||
            $modalidad === '' ||
            $fecha === '' ||
            $hora === ''
        ) {
            $this->redirigirError('datos');
        }

        // Validar identificador del especialista.

        if (!preg_match('/^[a-fA-F0-9]{24}$/', $especialistaId)) {
            $this->redirigirError('datos');
        }

        // Validar modalidad.

        if (!in_array($modalidad, ['Presencial', 'En línea'], true)) {
            $this->redirigirError('datos');
        }

        // Validar formato de fecha.

        $fechaObjeto = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if (
            !$fechaObjeto ||
            $fechaObjeto->format('Y-m-d') !== $fecha
        ) {
            $this->redirigirError('fecha');
        }

        // Validar horario permitido.

        $horariosPermitidos = [
            '10:00',
            '11:00',
            '12:00',
            '16:00',
            '17:00'
        ];

        if (!in_array($hora, $horariosPermitidos, true)) {
            $this->redirigirError('datos');
        }

        // Validar fecha y hora actual.

        $zonaHoraria = new \DateTimeZone('America/Monterrey');

        $ahora = new \DateTimeImmutable('now', $zonaHoraria);

        $fechaHoraCita = \DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $fecha . ' ' . $hora,
            $zonaHoraria
        );

        if (!$fechaHoraCita || $fechaHoraCita <= $ahora) {
            $this->redirigirError('horario');
        }

        $modelo = new CitaModel();

        // Obtener especialista real.

        $espDoc = $modelo->obtenerEspecialistaPorId($especialistaId);

        if (!$espDoc) {
            $this->redirigirError('datos');
        }

        $espInfo = $this->formatearEspecialista($espDoc);

        // Validar modalidad ofrecida por especialista.

        $modalidadesEspecialista = strtolower($espInfo['modalidad']);

        $modalidadNormalizada = strtolower($modalidad);

        if (
            $modalidadNormalizada === 'presencial' &&
            strpos($modalidadesEspecialista, 'presencial') === false
        ) {
            $this->redirigirError('datos');
        }

        if (
            $modalidadNormalizada === 'en línea' &&
            strpos($modalidadesEspecialista, 'en línea') === false
        ) {
            $this->redirigirError('datos');
        }

        // Comprobar horario ocupado.

        if ($modelo->horarioOcupado(
            $especialistaId,
            $fecha,
            $hora,
            $idCita !== '' ? $idCita : null
        )) {
            $this->redirigirError('ocupado');
        }

        // Preparar información de la cita.

        $datosCita = [
            'cliente_id' => (string) $_SESSION['id'],
            'cliente_correo' => (string) $_SESSION['correo'],
            'cliente_nombre' => (string) (
                $_SESSION['nombre'] ?? $_SESSION['usuario'] ?? 'Usuario'
            ),
            'especialista_id' => $espInfo['id'],
            'especialista_nombre' => $espInfo['nombre_completo'],
            'especialidad' => $espInfo['especialidad'],
            'modalidad' => $modalidad,
            'fecha' => $fecha,
            'hora' => $hora,
            'motivo' => $motivo
        ];

        // =====================================
        // MODIFICAR CITA
        // =====================================

        if ($idCita !== '') {

            $ok = $modelo->actualizarCita(
                $idCita,
                (string) $_SESSION['id'],
                $datosCita
            );

            if ($ok) {
                header("Location: calendario.php?modificacion=exitosa");
                exit();
            }

            $this->redirigirError('datos');
        }

        // =====================================
        // REGISTRAR CITA NUEVA
        // =====================================

        $datosCita['estado'] = 'Pendiente';

        $ok = $modelo->crearCita($datosCita);

        if ($ok) {

            $mes = substr($fecha, 0, 7);

            header(
                "Location: calendario.php?mes=" .
                urlencode($mes) .
                "&registro=exitoso"
            );

            exit();
        }

        $this->redirigirError('datos');
    }

    // =====================================
    // CANCELAR CITA
    // =====================================

    public function cancelarCita(): void {

        $this->verificarSesion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: calendario.php");
            exit();
        }

        $idCita = trim($_POST['id_cita'] ?? '');

        if (!preg_match('/^[a-fA-F0-9]{24}$/', $idCita)) {
            header("Location: calendario.php?error=cita");
            exit();
        }

        $modelo = new CitaModel();

        $ok = $modelo->cancelarCita(
            $idCita,
            (string) $_SESSION['id']
        );

        header(
            $ok
                ? "Location: calendario.php?cancelacion=exitosa"
                : "Location: calendario.php?error=cita"
        );

        exit();
    }

    // =====================================
    // CARGAR CALENDARIO
    // =====================================

    public function cargarCalendario(?string $mesParam): array {

        $this->verificarSesion();

        $mesActual = (
            $mesParam &&
            preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mesParam)
        ) ? $mesParam : date('Y-m');

        $inicioMes = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $mesActual . '-01'
        );

        $mesAnterior = $inicioMes->modify('-1 month')->format('Y-m');
        $mesSiguiente = $inicioMes->modify('+1 month')->format('Y-m');

        $mesesEs = [
            '01' => 'Enero', '02' => 'Febrero',
            '03' => 'Marzo', '04' => 'Abril',
            '05' => 'Mayo', '06' => 'Junio',
            '07' => 'Julio', '08' => 'Agosto',
            '09' => 'Septiembre', '10' => 'Octubre',
            '11' => 'Noviembre', '12' => 'Diciembre'
        ];

        $mesCortoEs = [
            '01' => 'ENE', '02' => 'FEB',
            '03' => 'MAR', '04' => 'ABR',
            '05' => 'MAY', '06' => 'JUN',
            '07' => 'JUL', '08' => 'AGO',
            '09' => 'SEP', '10' => 'OCT',
            '11' => 'NOV', '12' => 'DIC'
        ];

        $anioStr = $inicioMes->format('Y');
        $mesNumStr = $inicioMes->format('m');

        $modelo = new CitaModel();

        $citasDocs = $modelo->obtenerCitasPorMes(
            $mesActual,
            (string) $_SESSION['id'],
            (string) ($_SESSION['rol'] ?? '0')
        );

        $citasPorDia = [];
        $listadoCitas = [];

        foreach ($citasDocs as $c) {

            $fechaStr = (string) ($c['fecha'] ?? '');
            $diaNum = (int) substr($fechaStr, 8, 2);

            $item = [
                'id' => (string) $c['_id'],
                'fecha' => $fechaStr,
                'dia_dos_digitos' => str_pad(
                    (string) $diaNum,
                    2,
                    '0',
                    STR_PAD_LEFT
                ),
                'mes_corto' => $mesCortoEs[$mesNumStr],
                'hora' => (string) ($c['hora'] ?? ''),
                'modalidad' => (string) ($c['modalidad'] ?? ''),
                'motivo' => (string) ($c['motivo'] ?? ''),
                'estado' => (string) ($c['estado'] ?? 'Pendiente'),
                'especialista_nombre' => (string) (
                    $c['especialista_nombre'] ?? 'Especialista'
                ),
                'especialidad' => (string) (
                    $c['especialidad'] ?? 'Psicología Clínica'
                )
            ];

            $listadoCitas[] = $item;

            if ($diaNum >= 1 && $diaNum <= (int) $inicioMes->format('t')) {
                $citasPorDia[$diaNum][] = $item;
            }
        }

        return [
            'mesActual' => $mesActual,
            'mesAnterior' => $mesAnterior,
            'mesSiguiente' => $mesSiguiente,
            'tituloMes' => $mesesEs[$mesNumStr] . ' ' . $anioStr,
            'diasEnMes' => (int) $inicioMes->format('t'),
            'diaSemanaInicio' => (int) $inicioMes->format('w'),
            'hoyFecha' => date('Y-m-d'),
            'citasPorDia' => $citasPorDia,
            'listadoCitas' => $listadoCitas
        ];
    }
}
