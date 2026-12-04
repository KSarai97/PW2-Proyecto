<?php
require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Controllers\CitaController;

$controller = new CitaController();
$data = $controller->cargarCalendario($_GET['mes'] ?? null);
$e = fn($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

$diasSemana = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/calendario.css">
    <link rel="icon" type="image/png" href="../img/logo.png">
    <title>Calendario de Citas</title>
</head>
<body>

    <header class="site-header">
        <nav class="navbar">
            <ul>
                <li><a href="../index.php">Página principal</a></li>
                <li><a href="perfilUs.php">Perfil de usuario</a></li>
                <?php if (($_SESSION['rol'] ?? '') !== '1'): ?>
                    <li><a href="/Views/Especialistas.php" title="Conoce a nuestros especialistas">Especialistas</a></li>
                    <li><a href="/Views/citas.php" title="Agendar cita">Agendar citas</a></li>
                 <?php endif; ?>
                <li><a href="Foro.php">Foro</a></li>
                <li><a href="logout.php" title="Cerrar sesión">Cerrar sesión</a></li>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <div class="calendar-container">
            <div class="calendar-header">
                <h1>Calendario de <em>Citas</em></h1>
                <div class="month-navigation">
                    <a class="nav-btn" href="calendario.php?mes=<?= urlencode($data['mesAnterior']) ?>" title="Mes anterior" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">&lt;</a>
                    <h2><?= $e($data['tituloMes']) ?></h2>
                    <a class="nav-btn" href="calendario.php?mes=<?= urlencode($data['mesSiguiente']) ?>" title="Mes siguiente" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none;">&gt;</a>
                </div>
            </div>

            <div class="calendar-grid">
                <?php foreach ($diasSemana as $label): ?>
                    <div class="day-label"><?= $e($label) ?></div>
                <?php endforeach; ?>

                <?php for ($i = 0; $i < $data['diaSemanaInicio']; $i++): ?>
                    <div class="calendar-day empty"></div>
                <?php endfor; ?>

                <?php for ($dia = 1; $dia <= $data['diasEnMes']; $dia++): ?>
                    <?php
                    $fechaCelda = $data['mesActual'] . '-' . str_pad((string) $dia, 2, '0', STR_PAD_LEFT);
                    $citasDia = $data['citasPorDia'][$dia] ?? [];
                    $tieneEvento = !empty($citasDia);
                    $esHoy = ($fechaCelda === $data['hoyFecha']);
                    $clases = 'calendar-day' . ($tieneEvento ? ' has-event' : '') . ($esHoy ? ' today' : '');
                    ?>
                    <div class="<?= $e($clases) ?>">
                        <span><?= $dia ?></span>
                        <?php foreach ($citasDia as $citaDia): ?>
                            <?php $esPendiente = strtolower($citaDia['estado']) === 'pendiente'; ?>
                            <span class="event-pill <?= $esPendiente ? 'pendiente' : '' ?>">
                                <?= $e($citaDia['hora']) ?> · <?= $e($citaDia['especialista_nombre']) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="upcoming-appointments">
                <h3>Citas programadas en <?= $e($data['tituloMes']) ?></h3>

                <?php foreach ($data['listadoCitas'] as $cita): ?>
                    <?php
                    $estadoLower = strtolower($cita['estado']);
                    $aceptada = in_array($estadoLower, ['aceptado', 'confirmada'], true);
                    $rechazada = $estadoLower === 'rechazada';
                    $claseEstado = $aceptada ? 'status-confirmed' : 'status-pending';
                    ?>
                    <div class="appointment-card">
                        <div class="appointment-date">
                            <span class="day"><?= $e($cita['dia_dos_digitos']) ?></span>
                            <span class="month"><?= $e($cita['mes_corto']) ?></span>
                        </div>

                        <div class="appointment-info">
                            <strong><?= $e($cita['especialista_nombre']) ?></strong>
                            <p><?= $e($cita['especialidad']) ?> — <?= $e($cita['hora']) ?> · Modalidad: <?= $e($cita['modalidad']) ?></p>
                            <p>Disponibilidad del especialista: <?= $e($cita['horarios_especialista']) ?></p>
                            <?php if (!empty($cita['motivo'])): ?>
                                <p><strong>Motivo de consulta:</strong> <?= $e($cita['motivo']) ?></p>
                            <?php endif; ?>
                            <?php if ($rechazada && !empty($cita['motivo_rechazo'])): ?>
                                <p><strong>Motivo del rechazo:</strong> <?= $e($cita['motivo_rechazo']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:8px; align-items:flex-end;">
                            <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                                <span class="appointment-status <?= $e($claseEstado) ?>">
                                    <?= $e($cita['estado']) ?>
                                </span>

                                <?php if (!empty($data['esEspecialista']) && !$aceptada && !$rechazada): ?>
                                    <form action="ResponderCita.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="cita_id" value="<?= $e($cita['id']) ?>">
                                        <input type="hidden" name="mes" value="<?= $e($data['mesActual']) ?>">
                                        <input type="hidden" name="accion" value="aceptar">
                                        <button type="submit" class="appointment-status status-confirmed" style="border:none; cursor:pointer;">
                                            Aceptar
                                        </button>
                                    </form>

                                    <button type="button"
                                            class="appointment-status status-pending"
                                            style="border:none; cursor:pointer;"
                                            onclick="toggleRechazo('<?= $e($cita['id']) ?>')">
                                        Rechazar
                                    </button>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($data['esEspecialista']) && !$aceptada && !$rechazada): ?>
                                <form id="form-rechazo-<?= $e($cita['id']) ?>"
                                    action="ResponderCita.php"
                                    method="POST"
                                    style="display:none; width:100%; max-width:340px; margin-top:4px;">
                                    <input type="hidden" name="cita_id" value="<?= $e($cita['id']) ?>">
                                    <input type="hidden" name="mes" value="<?= $e($data['mesActual']) ?>">
                                    <input type="hidden" name="accion" value="negar">
                                    <input type="text"
                                        name="motivo_rechazo"
                                        placeholder="Motivo del rechazo..."
                                        required
                                        style="width:100%; padding:8px 12px; border-radius:12px; border:1px solid var(--linea); margin-bottom:6px; font-family:inherit;">
                                    <button type="submit" class="appointment-status status-pending" style="border:none; cursor:pointer; width:100%;">
                                        Confirmar rechazo
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
    function toggleRechazo(id) {
        const form = document.getElementById('form-rechazo-' + id);
        if (!form) return;
        form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
        const input = form.querySelector('input[name="motivo_rechazo"]');
        if (form.style.display === 'block' && input) {
            input.focus();
        }
    }
    </script>

    <footer class="site-footer">
        <p>&copy; 2026 Brote psique. Todos los derechos reservados.</p>
    </footer>

</body>
</html>