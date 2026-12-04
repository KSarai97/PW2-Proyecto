<?php
require_once __DIR__ . '/../../../vendor/autoload.php';

use App\Controllers\CitaController;

$controller = new CitaController();
$data = $controller->cargarFormularioCita();
$e = fn($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/index.css">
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
                <?php if (($_SESSION['rol'] ?? '') !== '1'): ?>
                        <li><a href="/Views/Especialistas.php" title="Conoce a nuestros especialistas">Especialistas</a></li>
                        <li><a href="/Views/citas.php" title="Agendar cita">Agendar citas</a></li>
                <?php endif; ?>
                <li><a href="Foro.php">Foro</a></li>
                <li><a href="../logout.php" title="Cerrar sesión">Cerrar sesión</a></li>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="form-header">
                <h1>Agendar <em>Cita</em></h1>
                <p>Selecciona a tu especialista y el horario de tu preferencia</p>
            </div>

            <form action="procesar_cita.php" method="POST">
                <fieldset>
                    <legend>Detalles del especialista</legend>
                    
                    <div class="field">
                        <label for="especialista">Seleccionar Especialista:</label>
                        <select id="especialista" name="id_especialista" required>
                            <option value="" disabled <?= $data['especialistaSeleccionado'] === '' ? 'selected' : '' ?>>-- Elige un profesional --</option>
                            <?php foreach ($data['especialistas'] as $esp): ?>
                                <option value="<?= $e($esp['id']) ?>"
                                    data-dias="<?= $e(json_encode($esp['dias_semana'])) ?>"
                                    <?= $data['especialistaSeleccionado'] === $esp['id'] ? 'selected' : '' ?>>
                                    <?= $e($esp['nombre_completo']) ?> - <?= $e($esp['especialidad']) ?> (<?= $e($esp['horarios']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="modalidad">Modalidad:</label>
                        <select id="modalidad" name="modalidad" required>
                            <option value="Presencial">Presencial (Consultorio)</option>
                            <option value="En línea">En línea (Videollamada)</option>
                        </select>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Fecha y Horario</legend>

                    <div class="field-grid">
                        <div class="field">
                            <label for="fecha">Fecha:</label>
                            <input type="hidden" id="fecha" name="fecha" required>

                            <div class="picker">
                                <div class="month-navigation">
                                    <button type="button" id="mes-anterior" class="nav-btn" aria-label="Mes anterior">&lt;</button>
                                    <h2 id="mes-titulo"></h2>
                                    <button type="button" id="mes-siguiente" class="nav-btn" aria-label="Mes siguiente">&gt;</button>
                                </div>

                                <div id="calendario-grid" class="calendar-grid" role="group" aria-label="Seleccionar fecha de la cita">
                                    <div class="day-label">Dom</div>
                                    <div class="day-label">Lun</div>
                                    <div class="day-label">Mar</div>
                                    <div class="day-label">Mié</div>
                                    <div class="day-label">Jue</div>
                                    <div class="day-label">Vie</div>
                                    <div class="day-label">Sáb</div>
                                </div>

                                <p id="fecha-elegida" class="picked-date">Selecciona un día disponible en el calendario.</p>
                            </div>
                        </div>

                        <div class="field">
                            <label for="hora">Horario disponible:</label>
                            <select id="hora" name="hora" required>
                                <option value="" disabled selected>-- Selecciona hora --</option>
                                <option value="10:00 AM">10:00 AM</option>
                                <option value="11:00 AM">11:00 AM</option>
                                <option value="12:00 PM">12:00 PM</option>
                                <option value="04:00 PM">04:00 PM</option>
                                <option value="05:00 PM">05:00 PM</option>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Motivo o Notas (Opcional)</legend>
                    <div class="field">
                        <label for="motivo">Breve motivo de la consulta:</label>
                        <textarea id="motivo" name="motivo" rows="3" placeholder="Describe brevemente tus inquietudes o síntomas..."></textarea>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit">Confirmar Cita</button>
                </div>
            </form>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; 2026 Brote psique. Todos los derechos reservados.</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const MESES = [
                'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
            ];
            const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
            const HORARIOS_BASE = ['10:00 AM', '11:00 AM', '12:00 PM', '04:00 PM', '05:00 PM'];

            const selectEspecialista = document.getElementById('especialista');
            const selectHora = document.getElementById('hora');
            const grid = document.getElementById('calendario-grid');
            const titulo = document.getElementById('mes-titulo');
            const btnAnterior = document.getElementById('mes-anterior');
            const btnSiguiente = document.getElementById('mes-siguiente');
            const campoFecha = document.getElementById('fecha');
            const textoFecha = document.getElementById('fecha-elegida');

            const ocupadasPorEspecialista = <?= json_encode($data['ocupadasPorEspecialista'] ?? []) ?>;

            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);

            let anio = hoy.getFullYear();
            let mes = hoy.getMonth();

            function pad(n) {
                return String(n).padStart(2, '0');
            }

            function obtenerConfigEspecialista() {
                const espId = selectEspecialista ? selectEspecialista.value : '';
                const opt = selectEspecialista ? selectEspecialista.selectedOptions[0] : null;
                let diasPermitidos = [1, 2, 3, 4, 5];

                if (opt && opt.dataset.dias) {
                    try {
                        const parsed = JSON.parse(opt.dataset.dias);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            diasPermitidos = parsed;
                        }
                    } catch (_) {}
                }

                const ocupadas = (espId && ocupadasPorEspecialista[espId]) ? ocupadasPorEspecialista[espId] : {};
                return { espId, diasPermitidos, ocupadas };
            }

            function actualizarHorasDisponibles(fechaStr) {
                if (!selectHora) return;
                const { ocupadas } = obtenerConfigEspecialista();
                const horasOcupadas = ocupadas[fechaStr] || [];

                Array.from(selectHora.options).forEach((option) => {
                    if (!option.value) return;
                    const estaOcupada = horasOcupadas.includes(option.value);
                    option.disabled = estaOcupada;
                    if (estaOcupada && selectHora.value === option.value) {
                        selectHora.value = '';
                    }
                });
            }

            function dibujarCalendario() {
                if (!grid || !titulo || !campoFecha) return;

                const { espId, diasPermitidos, ocupadas } = obtenerConfigEspecialista();
                titulo.textContent = MESES[mes] + ' ' + anio;

                if (btnAnterior) {
                    btnAnterior.disabled = (anio === hoy.getFullYear() && mes === hoy.getMonth());
                }

                grid.querySelectorAll('.calendar-day').forEach((d) => d.remove());

                const primerDia = new Date(anio, mes, 1).getDay();
                const diasEnMes = new Date(anio, mes + 1, 0).getDate();

                for (let i = 0; i < primerDia; i++) {
                    const vacio = document.createElement('div');
                    vacio.className = 'calendar-day empty';
                    grid.appendChild(vacio);
                }

                for (let dia = 1; dia <= diasEnMes; dia++) {
                    const fechaStr = anio + '-' + pad(mes + 1) + '-' + pad(dia);
                    const celda = document.createElement('button');
                    celda.type = 'button';
                    celda.className = 'calendar-day';
                    celda.textContent = dia;

                    const fechaCelda = new Date(anio, mes, dia);
                    fechaCelda.setHours(0, 0, 0, 0);

                    const diaSemana = fechaCelda.getDay();
                    const horasOcupadasDia = ocupadas[fechaStr] || [];
                    const sinCupo = HORARIOS_BASE.every((h) => horasOcupadasDia.includes(h));
                    const tieneCitasDia = horasOcupadasDia.length > 0;

                    const esDiaLibre = Boolean(espId)
                        && fechaCelda >= hoy
                        && diasPermitidos.includes(diaSemana)
                        && !sinCupo
                        && !tieneCitasDia;

                    if (!esDiaLibre) {
                        celda.disabled = true;
                    }

                    if (fechaCelda.getTime() === hoy.getTime()) {
                        celda.classList.add('today');
                    }

                    if (fechaStr === campoFecha.value && esDiaLibre) {
                        celda.classList.add('selected');
                        celda.setAttribute('aria-pressed', 'true');
                    }

                    celda.addEventListener('click', () => {
                        campoFecha.value = fechaStr;
                        actualizarHorasDisponibles(fechaStr);
                        if (textoFecha) {
                            textoFecha.textContent = 'Fecha elegida: ' + DIAS[fechaCelda.getDay()] + ' ' +
                                fechaCelda.getDate() + ' de ' + MESES[fechaCelda.getMonth()].toLowerCase() + ' de ' + fechaCelda.getFullYear();
                        }
                        dibujarCalendario();
                    });

                    grid.appendChild(celda);
                }
            }

            if (selectEspecialista) {
                selectEspecialista.addEventListener('change', () => {
                    campoFecha.value = '';
                    if (selectHora) selectHora.value = '';
                    if (textoFecha) {
                        textoFecha.textContent = 'Selecciona un día libre en el calendario.';
                    }
                    dibujarCalendario();
                });
            }

            if (btnAnterior) {
                btnAnterior.addEventListener('click', () => {
                    mes--;
                    if (mes < 0) { mes = 11; anio--; }
                    dibujarCalendario();
                });
            }

            if (btnSiguiente) {
                btnSiguiente.addEventListener('click', () => {
                    mes++;
                    if (mes > 11) { mes = 0; anio++; }
                    dibujarCalendario();
                });
            }

            dibujarCalendario();
        });
        </script>
</body>
</html>