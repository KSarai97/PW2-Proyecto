<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Controllers\CitaController;

$controller = new CitaController();
$data = $controller->cargarFormularioCita();

$e = fn($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

$fechaSeleccionada = '';
$horaSeleccionada = '';
$meses = [
    'enero', 'febrero', 'marzo', 'abril',
    'mayo', 'junio', 'julio', 'agosto',
    'septiembre', 'octubre', 'noviembre', 'diciembre'
];

$fechaTexto = '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/calendario.css">
    <link rel="stylesheet" href="../css/citas.css">

    <link rel="icon" type="image/png" href="../img/logo.png">

    <title>Agendar Cita</title>
</head>

<body>

<header class="site-header">
    <nav class="navbar">
        <ul>
            <li><a href="../index.php">Página principal</a></li>
            <li><a href="perfilUs.php">Perfil de usuario</a></li>
            <li><a href="Especialistas.php">Perfil especialista</a></li>
            <li><a href="calendario.php">Calendario de citas</a></li>
            <li><a href="Foro.php">Foro</a></li>
            <li><a href="../logout.php">Cerrar sesión</a></li>
        </ul>
    </nav>
</header>

<main class="main-content">

<div class="container">

    <div class="form-header">
       <h1>
    <?= $data['citaEditar'] ? 'Modificar cita' : 'Agendar cita' ?>
</h1>
        <p>Elige a tu especialista y el día y la hora que mejor te acomoden.</p>
    </div>

    <form action="procesar_cita.php" method="POST" id="form-cita">

        <fieldset>
            <legend>Tu especialista</legend>

            <div class="field">
                <label for="especialista">Especialista</label>

                <select id="especialista" name="id_especialista" required>

                    <option value="" disabled
                        <?= $data['especialistaSeleccionado'] === '' ? 'selected' : '' ?>>
                        Elige un profesional
                    </option>

                    <?php foreach ($data['especialistas'] as $esp): ?>

                        <option
                            value="<?= $e($esp['id']) ?>"
                            <?= $data['especialistaSeleccionado'] === $esp['id'] ? 'selected' : '' ?>
                        >
                            <?= $e($esp['nombre_completo']) ?>
                            - <?= $e($esp['especialidad']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label for="modalidad">Modalidad</label>

               <select id="modalidad" name="modalidad" required>

    <option value="Presencial"
        <?= $data['modalidadSeleccionada'] === 'Presencial' ? 'selected' : '' ?>>
        Presencial (Consultorio)
    </option>

    <option value="En línea"
        <?= $data['modalidadSeleccionada'] === 'En línea' ? 'selected' : '' ?>>
        En línea (Videollamada)
    </option>

</select>
            </div>

        </fieldset>

        <fieldset>

            <legend>Fecha y horario</legend>

            <div class="picker">

                <div class="month-navigation">

                    <button type="button" class="nav-btn"
                        id="mes-anterior" aria-label="Mes anterior">
                        &lt;
                    </button>

                    <h2 id="mes-titulo" aria-live="polite"></h2>

                    <button type="button" class="nav-btn"
                        id="mes-siguiente" aria-label="Mes siguiente">
                        &gt;
                    </button>

                </div>

                <div class="calendar-grid" id="calendario-grid">

                    <div class="day-label">Dom</div>
                    <div class="day-label">Lun</div>
                    <div class="day-label">Mar</div>
                    <div class="day-label">Mié</div>
                    <div class="day-label">Jue</div>
                    <div class="day-label">Vie</div>
                    <div class="day-label">Sáb</div>

                </div>

               <input
    type="hidden"
    id="fecha"
    name="fecha"
    value="<?= $e($data['fechaSeleccionada']) ?>"
>
<?php if ($data['citaEditar']): ?>

    <input
        type="hidden"
        name="id_cita"
        value="<?= $e($data['citaEditar']['_id']) ?>"
    >

<?php endif; ?>

                <p class="picked-date" id="fecha-elegida" aria-live="polite">
                    Aún no eliges un día.
                </p>

            </div>

            <p class="group-label" id="horas-label">
                Horario disponible
            </p>

            <div class="time-slots" role="group" aria-labelledby="horas-label">

    <?php
    $horarios = [
        '10:00' => '10:00 AM',
        '11:00' => '11:00 AM',
        '12:00' => '12:00 PM',
        '16:00' => '04:00 PM',
        '17:00' => '05:00 PM'
    ];
    ?>

    <?php foreach ($horarios as $valor => $etiqueta): ?>

        <label class="time-option">

            <input
                type="radio"
                name="hora"
                value="<?= $e($valor) ?>"
                <?= $data['horaSeleccionada'] === $valor ? 'checked' : '' ?>
                <?= $valor === '10:00' ? 'required' : '' ?>
            >

            <span><?= $e($etiqueta) ?></span>

        </label>

    <?php endforeach; ?>

</div>

<p class="form-error" id="hora-error" role="alert" hidden>
    La hora seleccionada no es válida. Por favor, elige un horario
    posterior a la hora actual.
</p>
<?php if ($data['mensajeError'] === 'ocupado'): ?>

    <p class="form-error" role="alert">
        Este horario ya fue reservado por otro paciente.
        Por favor, selecciona otro horario disponible.
    </p>

<?php endif; ?>
        </fieldset>

        <fieldset>
            <legend>Motivo o notas (opcional)</legend>

            <div class="field">
                <label for="motivo">Lo que quieras compartir</label>

                <textarea
    id="motivo"
    name="motivo"
    rows="3"
    placeholder="Cuéntanos lo que quieras. Si prefieres, déjalo en blanco y háblalo en la sesión."
><?= $e($data['motivoSeleccionado']) ?></textarea>
            </div>
        </fieldset>

        <p class="form-error" id="fecha-error" role="alert" hidden>
            Elige un día en el calendario para continuar.
        </p>

        <div class="form-actions">
            <button type="submit">
    <?= $data['citaEditar'] ? 'Guardar modificaciones' : 'Confirmar cita' ?>
</button>
        </div>

    </form>

</div>

</main>

<footer class="site-footer">
    <p>&copy; 2026 Brote psique. Todos los derechos reservados.</p>
</footer>

<script src="../js/citas.js"></script>

</body>
</html>
