
const MESES = [
    'Enero', 'Febrero', 'Marzo', 'Abril',
    'Mayo', 'Junio', 'Julio', 'Agosto',
    'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
];

const DIAS = [
    'domingo', 'lunes', 'martes',
    'miércoles', 'jueves', 'viernes', 'sábado'
];

const grid = document.getElementById('calendario-grid');
const titulo = document.getElementById('mes-titulo');
const btnAnterior = document.getElementById('mes-anterior');
const btnSiguiente = document.getElementById('mes-siguiente');
const campoFecha = document.getElementById('fecha');
const textoFecha = document.getElementById('fecha-elegida');
const errorFecha = document.getElementById('fecha-error');
const formulario = document.getElementById('form-cita');

const campoEspecialista = document.getElementById('especialista');

const campoIdCita = document.querySelector(
    'input[name="id_cita"]'
);

let horariosOcupados = new Set();
let numeroSolicitud = 0;


const hoy = new Date();
hoy.setHours(0, 0, 0, 0);

let anio = hoy.getFullYear();
let mes = hoy.getMonth();

if (campoFecha.value) {
    const partes = campoFecha.value.split('-');

    if (partes.length === 3) {
        anio = Number(partes[0]);
        mes = Number(partes[1]) - 1;
    }
}

function pad(n) {
    return String(n).padStart(2, '0');
}


function actualizarHorarios() {

    if (!campoFecha.value) return;

    const ahora = new Date();

    const horarios = document.querySelectorAll(
        'input[name="hora"]'
    );

    horarios.forEach(radio => {

        const [horas, minutos] = radio.value.split(':').map(Number);

        const fechaHoraCita = new Date(
            campoFecha.value + 'T00:00:00'
        );

        fechaHoraCita.setHours(horas, minutos, 0, 0);

        // Bloquear horarios anteriores o iguales a la hora actual.
        const estaOcupado = horariosOcupados.has(radio.value);

const deshabilitar =
    fechaHoraCita <= ahora || estaOcupado;

radio.disabled = deshabilitar;

if (deshabilitar && radio.checked) {
    radio.checked = false;
}

const etiqueta = radio.closest('.time-option');

if (etiqueta) {

    etiqueta.classList.toggle(
        'hora-ocupada',
        estaOcupado
    );

    etiqueta.classList.toggle(
        'hora-deshabilitada',
        fechaHoraCita <= ahora
    );
}

// Cuando cambia el especialista.
campoEspecialista.addEventListener('change', () => {
    cargarHorariosOcupados();
});

        radio.disabled = deshabilitar;

        // Si el horario seleccionado ya pasó, quitar la selección.
        if (deshabilitar && radio.checked) {
            radio.checked = false;
        }

        // Indicar visualmente que el horario no está disponible.
        const etiqueta = radio.closest('.time-option');

        if (etiqueta) {
            etiqueta.classList.toggle(
                'hora-deshabilitada',
                deshabilitar
            );
        }

    });
}



async function cargarHorariosOcupados() {

    if (!campoFecha.value || !campoEspecialista.value) {
        horariosOcupados.clear();
        actualizarHorarios();
        return;
    }

    const solicitud = ++numeroSolicitud;

    const parametros = new URLSearchParams({
        especialista_id: campoEspecialista.value,
        fecha: campoFecha.value,
        id_cita: campoIdCita ? campoIdCita.value : ''
    });

    try {

        const respuesta = await fetch(
            'horarios_ocupados.php?' + parametros.toString(),
            { cache: 'no-store' }
        );

        if (!respuesta.ok) {
            throw new Error('Error al consultar horarios');
        }

        const datos = await respuesta.json();

        if (solicitud !== numeroSolicitud) return;

        horariosOcupados = new Set(datos.horarios);

        actualizarHorarios();

    } catch (error) {

        console.error(error);

        horariosOcupados.clear();

        actualizarHorarios();
    }
}


function dibujarCalendario() {
    titulo.textContent = MESES[mes] + ' ' + anio;

    btnAnterior.disabled =
        anio === hoy.getFullYear() && mes === hoy.getMonth();

    grid.querySelectorAll('.calendar-day').forEach(d => d.remove());

    const primerDia = new Date(anio, mes, 1).getDay();
    const diasEnMes = new Date(anio, mes + 1, 0).getDate();

    for (let i = 0; i < primerDia; i++) {
        const vacio = document.createElement('div');
        vacio.className = 'calendar-day empty';
        grid.appendChild(vacio);
    }

    for (let dia = 1; dia <= diasEnMes; dia++) {
        const fecha =
            anio + '-' + pad(mes + 1) + '-' + pad(dia);

        const celda = document.createElement('button');
        celda.type = 'button';
        celda.className = 'calendar-day';
        celda.textContent = dia;

        const fechaCelda = new Date(anio, mes, dia);
        fechaCelda.setHours(0, 0, 0, 0);

        if (fechaCelda < hoy) {
            celda.disabled = true;
        }

        if (fechaCelda.getTime() === hoy.getTime()) {
            celda.classList.add('today');
        }

        if (fecha === campoFecha.value) {
            celda.classList.add('selected');
            celda.setAttribute('aria-pressed', 'true');
        }

        celda.addEventListener('click', () => {
            elegirDia(fecha, fechaCelda);
        });

        grid.appendChild(celda);
    }
}

function elegirDia(fecha, objetoFecha) {
    campoFecha.value = fecha;

cargarHorariosOcupados();

    errorFecha.hidden = true;

    textoFecha.textContent =
        'Día elegido: ' +
        DIAS[objetoFecha.getDay()] + ' ' +
        objetoFecha.getDate() + ' de ' +
        MESES[objetoFecha.getMonth()].toLowerCase() +
        ' de ' + objetoFecha.getFullYear();

    actualizarHorarios();
    dibujarCalendario();
}

function mostrarFechaSeleccionada(fecha) {

    if (!fecha) return;

    const [anioFecha, mesFecha, diaFecha] = fecha
        .split('-')
        .map(Number);

    const objetoFecha = new Date(
        anioFecha,
        mesFecha - 1,
        diaFecha
    );

    textoFecha.textContent =
        'Día elegido: ' +
        DIAS[objetoFecha.getDay()] + ' ' +
        objetoFecha.getDate() + ' de ' +
        MESES[objetoFecha.getMonth()].toLowerCase() +
        ' de ' + objetoFecha.getFullYear();
}

function cambiarMes(delta) {
    const nuevaFecha = new Date(anio, mes + delta, 1);

    const fechaMinima = new Date(
        hoy.getFullYear(),
        hoy.getMonth(),
        1
    );

    if (nuevaFecha < fechaMinima) return;

    anio = nuevaFecha.getFullYear();
    mes = nuevaFecha.getMonth();

    dibujarCalendario();
}

btnAnterior.addEventListener('click', () => cambiarMes(-1));
btnSiguiente.addEventListener('click', () => cambiarMes(1));

formulario.addEventListener('submit', e => {
    actualizarHorarios();

    if (!campoFecha.value) {
        e.preventDefault();
        errorFecha.hidden = false;

        grid.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        return;
    }

    const horaSeleccionada = document.querySelector(
        'input[name="hora"]:checked'
    );

    if (!horaSeleccionada || horaSeleccionada.disabled) {
        e.preventDefault();
        alert('Selecciona un horario disponible.');
    }
});




dibujarCalendario();

if (campoFecha.value) {
    mostrarFechaSeleccionada(campoFecha.value);
}

actualizarHorarios();
cargarHorariosOcupados();


setInterval(actualizarHorarios, 30000);
