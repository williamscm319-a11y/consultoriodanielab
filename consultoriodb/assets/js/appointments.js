// Small UX helpers for appointments form
(function(){
    function qs(name){
        const url = new URL(window.location.href);
        return url.searchParams.get(name);
    }

    document.addEventListener('DOMContentLoaded', function(){
        const form = document.querySelector('form[action*="appointments_"]');
        if (!form) return;

        // Prefill paciente_id from querystring if present
        const pid = qs('patient_id');
        if (pid) {
            const sel = form.querySelector('select[name="paciente_id"]');
            if (sel) {
                sel.value = pid;
            }
        }

        // Default datetime to next hour if empty
        const dt = form.querySelector('input[name="fecha"]');
        if (dt && !dt.value) {
            const d = new Date();
            d.setHours(d.getHours()+1);
            d.setMinutes(0,0,0);
            const iso = d.toISOString().slice(0,16);
            dt.value = iso;
        }

        // Move focus to paciente select
        const first = form.querySelector('select[name="paciente_id"], input[name="fecha"]');
        if (first) first.focus();

        // Validation on submit
        form.addEventListener('submit', function(ev){
            const paciente = form.querySelector('select[name="paciente_id"]').value;
            const fecha = form.querySelector('input[name="fecha"]').value;
            if (!paciente) {
                ev.preventDefault();
                alert('Seleccione un paciente para la cita.');
                return false;
            }
            if (!fecha) {
                ev.preventDefault();
                alert('Ingrese fecha y hora de la cita.');
                return false;
            }
            // optionally basic ISO validation
            if (isNaN(Date.parse(fecha))) {
                ev.preventDefault();
                alert('Formato de fecha/hora no válido.');
                return false;
            }
            // all good
            return true;
        });
    });
})();
