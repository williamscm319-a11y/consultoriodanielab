<?php
// Calendar-based appointments view using FullCalendar
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf_token'];
// Load patients and treatments for the quick-create modal
require_once __DIR__ . '/../../Model/Patient.php';
require_once __DIR__ . '/../../Model/Treatment.php';
$patients = Patient::all();
$treatments = Treatment::all();
?>

<div class="content-header">
        <div>
                <h1>Citas</h1>
                <p class="muted">Visualiza y administra las citas en un calendario interactivo. Arrastra para reprogramar.</p>
        </div>
        <div>
                <a id="open-new-appointment" class="btn btn--primary btn-create" href="#" role="button" aria-label="Nueva cita">+ NUEVA CITA</a>
        </div>
</div>

<div id="calendar-container">
        <div id="calendar-actions"></div>
        <div id='calendar'></div>
</div>

<!-- Modal backdrop -->
<div id="modal-backdrop" class="calendar-modal-backdrop">
    <div class="calendar-modal" role="dialog" aria-modal="true" aria-hidden="true" id="modal-dialog">
        <h3 id="modal-title">Nueva cita</h3>
        <form id="modal-form" method="post" action="?r=appointments_store">
            <input type="hidden" name="csrf_token" value="<?=$csrf?>">
            <input type="hidden" name="id" id="form-id" value="">
            <div class="field">
                <label>Paciente</label>
                <select name="paciente_id" id="form-paciente">
                    <?php foreach ($patients as $p): ?>
                        <option value="<?=htmlspecialchars($p['id'])?>"><?=htmlspecialchars($p['nombre'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Tratamiento (opcional)</label>
                <select name="tratamiento_id" id="form-tratamiento">
                    <option value="">(ninguno)</option>
                    <?php foreach ($treatments as $t): ?>
                        <option value="<?=htmlspecialchars($t['id'])?>"><?=htmlspecialchars($t['nombre'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Fecha y hora</label>
                <input type="datetime-local" name="fecha" id="form-fecha" required>
            </div>
            <div class="field">
                <label>Duración (min)</label>
                <input type="number" name="duracion_min" id="form-duracion" value="60" min="15">
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="estado" id="form-estado">
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmada">Confirmada</option>
                </select>
            </div>
            <div class="actions">
                <button type="button" class="btn btn--secondary" id="modal-cancel">Cancelar</button>
                <button type="submit" class="btn btn--primary">Guardar cita</button>
            </div>
        </form>
    </div>
</div>

<!-- Event detail modal (view/edit/delete) -->
<div id="event-backdrop" class="calendar-modal-backdrop">
    <div class="calendar-modal" role="dialog" aria-modal="true" aria-hidden="true" id="event-dialog">
        <div id="event-content">
            <div class="event-detail-title" id="ev-title"></div>
            <div id="ev-datetime"></div>
            <div id="ev-notes" style="margin-top:8px;color:#555"></div>
            <div class="actions">
                <a href="#" id="ev-edit" class="btn btn--secondary">Editar</a>
                <a href="#" id="ev-delete" class="btn btn--danger">Eliminar</a>
                <button type="button" class="btn btn--primary" id="ev-close">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- FullCalendar CSS/JS via CDN -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/locales-all.min.js"></script>

<!-- Module CSS -->
<link rel="stylesheet" href="/consultoriodb/assets/css/modules/appointments.css">

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const modalBackdrop = document.getElementById('modal-backdrop');
    const modalForm = document.getElementById('modal-form');
    const formId = document.getElementById('form-id');
    const formFecha = document.getElementById('form-fecha');
    const openNew = document.getElementById('open-new-appointment');

    const eventBackdrop = document.getElementById('event-backdrop');
    const evTitle = document.getElementById('ev-title');
    const evDatetime = document.getElementById('ev-datetime');
    const evNotes = document.getElementById('ev-notes');
    const evEdit = document.getElementById('ev-edit');
    const evDelete = document.getElementById('ev-delete');

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'es',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        selectable: true,
        editable: true,
        navLinks: true,
        events: function(fetchInfo, successCallback, failureCallback) {
            const url = '/?r=appointments/calendarEvents';
            // Intentamos red de primero para obtener datos frescos (incluye cookies)
            fetch(url, { credentials: 'same-origin' })
                .then(function(resp){ if (!resp.ok) throw new Error('Network response not ok'); return resp.json(); })
                .then(function(data){
                    successCallback(data);
                    // Actualizar cache con la respuesta recibida
                    if ('caches' in window) {
                        caches.open('consultoriodb-v1').then(function(cache){
                            try { cache.put(url, new Response(JSON.stringify(data), { headers: { 'Content-Type': 'application/json' } })); } catch(e) { /* ignore */ }
                        });
                    }
                })
                .catch(function(){
                    // Fallback: intentar servir desde cache
                    if ('caches' in window) {
                        caches.match(url).then(function(res){
                            if (res) {
                                res.json().then(function(data){ successCallback(data); }).catch(function(){ successCallback([]); });
                            } else {
                                successCallback([]); // vacío si no hay cache
                            }
                        }).catch(function(){ successCallback([]); });
                    } else {
                        successCallback([]);
                    }
                });
        },
        select: function(info) {
            // open modal to create
            formId.value = '';
            // set datetime-local value
            const start = new Date(info.start);
            const iso = new Date(start.getTime() - (start.getTimezoneOffset()*60000)).toISOString().slice(0,16);
            formFecha.value = iso;
            modalBackdrop.style.display = 'flex';
            document.getElementById('modal-title').innerText = 'Nueva cita';
        },
        eventClick: function(info) {
            const ev = info.event;
            evTitle.innerText = ev.title;
            evDatetime.innerText = ev.start ? ev.start.toLocaleString() + (ev.end ? ' — ' + ev.end.toLocaleString() : '') : '';
            evNotes.innerText = '';
            // set edit/delete links
            evEdit.href = '?r=appointments_edit&id=' + encodeURIComponent(ev.id);
            evDelete.href = '?r=appointments_delete&id=' + encodeURIComponent(ev.id);
            evDelete.onclick = function(e){ if(!confirm('¿Eliminar cita?')) { e.preventDefault(); return false; } };
            eventBackdrop.style.display = 'flex';
        },
        eventDrop: function(info) {
            if (!confirm('¿Guardar reprogramación de la cita?')) { info.revert(); return; }
            // Simular llamada AJAX
            console.log('AJAX: actualizar cita', info.event.id, info.event.start, info.event.end);
            // Aquí harías fetch POST a un endpoint que actualice fecha
        }
    });

    calendar.render();

    // open new modal button
    openNew.addEventListener('click', function(e){ e.preventDefault(); formId.value=''; formFecha.value = new Date().toISOString().slice(0,16); modalBackdrop.style.display='flex'; document.getElementById('modal-title').innerText='Nueva cita'; });

    // modal cancel
    document.getElementById('modal-cancel').addEventListener('click', function(){ modalBackdrop.style.display='none'; });

    // event modal close
    document.getElementById('ev-close').addEventListener('click', function(){ eventBackdrop.style.display='none'; });

    // close modals on backdrop click
    modalBackdrop.addEventListener('click', function(e){ if (e.target === modalBackdrop) modalBackdrop.style.display='none'; });
    eventBackdrop.addEventListener('click', function(e){ if (e.target === eventBackdrop) eventBackdrop.style.display='none'; });
});
</script>

<!-- Service Worker registration for offline calendar -->
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js').then(function(reg){
            // registration successful
            console.log('ServiceWorker registrado con scope:', reg.scope);
        }).catch(function(err){
            console.warn('ServiceWorker registro falló:', err);
        });
    });
}
</script>
