let todosServicios = [];
let todasDisponibilidades = [];
let mesActual, anioActual, diasDisponiblesGlobal;

// Recibe los servicios desde PHP via json_encode y los guarda en memoria
function inicializarServicios(servicios) {
    todosServicios = servicios;
}

// Se ejecuta al cambiar el select de profesional
// Filtra los servicios del profesional seleccionado y carga su disponibilidad
function filtrarServicios() {
    const profesionalId = parseInt(document.getElementById('profesional_id').value);
    const selectServicio = document.getElementById('servicio_id');

    selectServicio.innerHTML = '<option value="">Seleccionar...</option>';

    if (!profesionalId) {
        document.getElementById('calendario-container').style.display = 'none';
        return;
    }

    // Filtramos del array global solo los servicios del profesional elegido
    const serviciosFiltrados = todosServicios.filter(s => parseInt(s.profesional_id) === profesionalId);

    if (serviciosFiltrados.length === 0) {
        selectServicio.innerHTML = '<option value="">Este profesional no tiene servicios</option>';
    } else {
        serviciosFiltrados.forEach(s => {
            const option = document.createElement('option');
            option.value = s.id;
            option.textContent = s.nombre + ' - ' + s.precio + '€ (' + s.duracion + ' min)';
            selectServicio.appendChild(option);
        });
    }

    cargarDisponibilidadProfesional(profesionalId);
}

// Llama a la API para obtener los días y horas disponibles del profesional
// async/await permite esperar la respuesta sin bloquear el navegador
async function cargarDisponibilidadProfesional(profesionalId) {
    const token = document.getElementById('token').value;
    const res = await fetch('http://127.0.0.1:8000/api/disponibilidades/' + profesionalId, {
        headers: { 'Authorization': 'Bearer ' + token }
    });
    todasDisponibilidades = await res.json();
    generarCalendario();
}

function generarCalendario() {
    const container = document.getElementById('calendario-container');
    container.style.display = 'block';

    const hoy = new Date();
    mesActual = hoy.getMonth();
    anioActual = hoy.getFullYear();

    // Extraemos solo los números de día (1=Lunes...7=Domingo) de la disponibilidad
    const diasDisponibles = todasDisponibilidades.map(d => parseInt(d.dia_semana));

    let html = '<div class="card mt-3"><div class="card-body">';
    html += '<h5 class="card-title">📅 Selecciona un día</h5>';
    html += '<div class="d-flex justify-content-between align-items-center mb-3">';
    html += '<button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarMes(-1)">◀</button>';
    html += '<strong id="titulo-mes"></strong>';
    html += '<button type="button" class="btn btn-sm btn-outline-secondary" onclick="cambiarMes(1)">▶</button>';
    html += '</div>';
    html += '<div id="grid-calendario"></div>';
    html += '<div id="horarios-container" class="mt-3"></div>';
    html += '</div></div>';

    container.innerHTML = html;
    renderCalendario(mesActual, anioActual, diasDisponibles);
}

function renderCalendario(mes, anio, diasDisponibles) {
    mesActual = mes;
    anioActual = anio;
    diasDisponiblesGlobal = diasDisponibles;

    const nombresMes = ['Enero','Febrero','Marzo','Abril','Mayo','Junio',
                        'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    document.getElementById('titulo-mes').textContent = nombresMes[mes] + ' ' + anio;

    const primerDia = new Date(anio, mes, 1);
    const ultimoDia = new Date(anio, mes + 1, 0); // Día 0 del mes siguiente = último día del mes actual
    const hoy = new Date();
    hoy.setHours(0,0,0,0);

    // getDay() devuelve 0=Domingo...6=Sábado, lo convertimos a 0=Lunes...6=Domingo
    let diaInicio = primerDia.getDay();
    diaInicio = diaInicio === 0 ? 6 : diaInicio - 1;

    let html = `<div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;">
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Lun</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Mar</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Mié</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Jue</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Vie</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Sáb</div>
    <div style="text-align:center;font-weight:bold;padding:8px;background:#212529;color:white;border-radius:4px;">Dom</div>
    `;

    // Celdas vacías para alinear el primer día en su columna correcta
    for (let i = 0; i < diaInicio; i++) {
        html += `<div></div>`;
    }

    for (let dia = 1; dia <= ultimoDia.getDate(); dia++) {
        const fecha = new Date(anio, mes, dia);
        fecha.setHours(0,0,0,0);

        // getDay() devuelve 0 para domingo, lo convertimos a 7 para mantener el estándar ISO
        let diaSemana = fecha.getDay();
        diaSemana = diaSemana === 0 ? 7 : diaSemana;

        const disponible = diasDisponibles.includes(diaSemana);
        const pasado = fecha < hoy;

        // Formato YYYY-MM-DD que espera el backend
        const fechaStr = anio + '-' + String(mes+1).padStart(2,'0') + '-' + String(dia).padStart(2,'0');
        const estiloBase = `text-align:center;padding:10px 4px;border-radius:6px;font-weight:bold;font-size:14px;`;

        if (pasado) {
            html += `<div style="${estiloBase}color:#ccc;background:#f9f9f9;">${dia}</div>`;
        } else if (disponible) {
            // Los días disponibles son clicables y llaman a seleccionarDia()
            html += `<div style="${estiloBase}background:#198754;color:white;cursor:pointer;"
                        onmouseover="this.style.background='#146c43'"
                        onmouseout="this.style.background='#198754'"
                        onclick="seleccionarDia('${fechaStr}', ${diaSemana}, this)">${dia}</div>`;
        } else {
            html += `<div style="${estiloBase}background:#fff0f0;color:#ccc;">${dia}</div>`;
        }
    }

    html += `</div>`;
    html += `<div class="mt-2 d-flex gap-3" style="font-size:13px;">
        <span><span style="display:inline-block;width:12px;height:12px;background:#198754;border-radius:2px;"></span> Disponible</span>
        <span><span style="display:inline-block;width:12px;height:12px;background:#fff0f0;border:1px solid #ddd;border-radius:2px;"></span> No disponible</span>
    </div>`;

    document.getElementById('grid-calendario').innerHTML = html;
    document.getElementById('horarios-container').innerHTML = '';
}

// Navega entre meses sumando o restando 1 al mes actual
function cambiarMes(delta) {
    mesActual += delta;
    if (mesActual > 11) { mesActual = 0; anioActual++; }
    if (mesActual < 0) { mesActual = 11; anioActual--; }
    renderCalendario(mesActual, anioActual, diasDisponiblesGlobal);
}

// Se ejecuta al hacer clic en un día disponible del calendario
async function seleccionarDia(fecha, diaSemana, td) {
    document.getElementById('fecha').value = fecha;

    // Resetea el color de todos los días y marca el seleccionado en azul
    document.querySelectorAll('#grid-calendario div[onclick]').forEach(t => {
        t.style.background = '#198754';
        t.style.color = 'white';
    });
    td.style.background = '#0d6efd';

    // Consultamos a la API qué horas ya están reservadas ese día para ese profesional
    const token = document.getElementById('token').value;
    const profesionalId = document.getElementById('profesional_id').value;
    const res = await fetch(`http://127.0.0.1:8000/api/citas-ocupadas/${profesionalId}/${fecha}`, {
        headers: { 'Authorization': 'Bearer ' + token }
    });
    const horasOcupadas = await res.json(); // Ejemplo: ["08:00", "09:00"]

    // Filtramos la disponibilidad solo para el día de la semana seleccionado
    const disponibilidadDia = todasDisponibilidades.filter(d => parseInt(d.dia_semana) === diaSemana);

    let html = `<div class="card mt-3"><div class="card-body">`;
    html += `<h6 class="card-title">🕐 Horarios disponibles — ${fecha}</h6>`;
    html += `<div class="d-flex flex-wrap gap-2">`;

    let hayHorarios = false;

    disponibilidadDia.forEach(d => {
        const horaInicio = d.hora_inicio.substring(0,5);
        const horaFin = d.hora_fin.substring(0,5);

        // Generamos slots de 30 minutos desde hora_inicio hasta hora_fin
        let horaActual = horaInicio;
        while (horaActual < horaFin) {
            if (horasOcupadas.includes(horaActual)) {
                // Hora ya reservada: botón desactivado
                html += `<button type="button" class="btn btn-secondary btn-sm" disabled>${horaActual} ✗</button>`;
            } else {
                // Hora libre: botón seleccionable
                html += `<button type="button" class="btn btn-outline-success btn-sm horario-btn" 
                            onclick="seleccionarHora('${horaActual}', this)">${horaActual}</button>`;
                hayHorarios = true;
            }
            // Sumamos 30 minutos convirtiendo la hora a minutos totales y de vuelta a HH:MM
            const [h, m] = horaActual.split(':').map(Number);
            const totalMin = h * 60 + m + 30;
            horaActual = String(Math.floor(totalMin/60)).padStart(2,'0') + ':' + String(totalMin%60).padStart(2,'0');
        }
    });

    if (!hayHorarios) {
        html += `<p class="text-muted">No hay horarios disponibles para este día</p>`;
    }

    html += `</div></div></div>`;
    document.getElementById('horarios-container').innerHTML = html;
}

// Guarda la hora seleccionada en el campo hidden del formulario
function seleccionarHora(hora, btn) {
    document.getElementById('hora').value = hora;

    // Desmarca todos los botones y marca el seleccionado en verde
    document.querySelectorAll('.horario-btn').forEach(b => {
        b.classList.remove('btn-success');
        b.classList.add('btn-outline-success');
    });
    btn.classList.remove('btn-outline-success');
    btn.classList.add('btn-success');
}

document.addEventListener('DOMContentLoaded', function() {
    const selectProfesional = document.getElementById('profesional_id');
    if (selectProfesional) {
        selectProfesional.addEventListener('change', filtrarServicios);
    }

    // Las alertas de éxito y error desaparecen con fadeout tras 7 segundos
    setTimeout(function() {
        const alertaError = document.getElementById('alerta-error');
        const alertaOk = document.getElementById('alerta-ok');
        if (alertaError) alertaError.style.transition = 'opacity 1s';
        if (alertaOk) alertaOk.style.transition = 'opacity 1s';
        setTimeout(function() {
            if (alertaError) alertaError.style.opacity = '0';
            if (alertaOk) alertaOk.style.opacity = '0';
            setTimeout(function() {
                if (alertaError) alertaError.style.display = 'none';
                if (alertaOk) alertaOk.style.display = 'none';
            }, 1000);
        }, 7000);
    }, 100);
});