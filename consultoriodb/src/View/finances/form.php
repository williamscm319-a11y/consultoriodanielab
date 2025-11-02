<?php
$payment = $payment ?? null;
$patients = $patients ?? [];
$csrf = $csrf ?? '';
$action = $action ?? '';
$error = $error ?? null; // Agregado para capturar errores del controlador
?>
<div style="max-width:720px;margin-bottom:18px;">
    <h2><?= $payment && !empty($payment['id']) ? 'Editar pago' : 'Registrar pago' ?></h2>
    
    <?php if ($error): ?>
    <div style="background-color: #fdd; border: 1px solid #c00; padding: 10px; margin-bottom: 15px; border-radius: 4px; color: #c00; font-weight: bold;">
        Error: <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="post" action="?r=<?=htmlspecialchars($action)?>">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
        <?php if ($payment && !empty($payment['id'])): ?>
            <input type="hidden" name="id" value="<?=htmlspecialchars($payment['id'])?>">
        <?php endif; ?>

        <div class="field">
            <label>Paciente</label>
            <select name="paciente_id" required>
                <option value="">Seleccionar paciente</option>
                <?php foreach ($patients as $pt): ?>
                    <option value="<?=htmlspecialchars($pt['id'])?>" <?=($payment && ($payment['paciente_id'] ?? '') == $pt['id'])?'selected':''?>><?=htmlspecialchars($pt['nombre'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="finances-details" style="display:none;">
            <div class="field">
                <label>Vincular a</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <select name="cita_id">
                        <option value="">Seleccionar cita (opcional)</option>
                        <?php foreach (($appointments ?? []) as $a): ?>
                            <option value="<?=htmlspecialchars($a['id'])?>" <?=($payment && ($payment['cita_id'] ?? '')==$a['id'])?'selected':''?>>ID <?=htmlspecialchars($a['id'])?> — <?=htmlspecialchars($a['fecha'])?> — <?=htmlspecialchars($a['paciente_nombre'] ?? ($a['paciente_name'] ?? '(sin paciente)'))?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="tratamiento_id">
                        <option value="">Seleccionar tratamiento (opcional)</option>
                        <?php foreach (($treatments ?? []) as $t): ?>
                            <option value="<?=htmlspecialchars($t['id'])?>" data-price="<?=htmlspecialchars($t['precio'] ?? 0)?>" <?=($payment && ($payment['tratamiento_id'] ?? '')==$t['id'])?'selected':''?>><?=htmlspecialchars($t['nombre'])?> — <?=htmlspecialchars(number_format((float)($t['precio'] ?? 0),2,',','.'))?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label>Monto paciente (copago)</label>
                <input type="text" name="monto_copago" required value="<?=htmlspecialchars($payment['monto_copago'] ?? ($payment['monto'] ?? ''))?>" placeholder="0.00">
            </div>

            <div class="field">
                <label>Monto convenio (facturable)</label>
                <input type="text" name="monto_convenio" value="<?=htmlspecialchars($payment['monto_convenio'] ?? '')?>" placeholder="0.00">
            </div>

            <div class="field">
                <label>Total</label>
                <!-- Se ha simplificado ligeramente el cálculo inicial, confiando en JS para la actualización dinámica -->
                <?php
                    $monto_display = 0.00;
                    if ($payment) {
                        $monto_display = (float)($payment['monto'] ?? ((float)($payment['monto_copago'] ?? 0) + (float)($payment['monto_convenio'] ?? 0)));
                    }
                ?>
                <input type="text" name="monto" readonly value="<?=htmlspecialchars(number_format($monto_display,2,',','.'))?>">
            </div>

            <div class="field">
                <label>Tipo de pago</label>
                <select name="tipo_pago">
                <?php $types = ['fianza','pago_sesion','copago_seguro','pago_convenio','abono_saldo']; ?>
                <?php foreach ($types as $t): ?>
                    <option value="<?=htmlspecialchars($t)?>" <?=($payment && ($payment['tipo_pago']??'')==$t)?'selected':''?>><?=htmlspecialchars(str_replace('_',' ',ucfirst($t)))?></option>
                <?php endforeach; ?>
            </select>
        </div>

            <div class="field">
                <label>Método</label>
                <select name="metodo">
                <?php $methods = ['efectivo','tarjeta_debito','tarjeta_credito','transferencia','cheque','convenio_factura']; ?>
                <?php foreach ($methods as $m): ?>
                    <option value="<?=htmlspecialchars($m)?>" <?=($payment && ($payment['metodo']??'')==$m)?'selected':''?>><?=htmlspecialchars(str_replace('_',' ',ucfirst($m)))?></option>
                <?php endforeach; ?>
            </select>
        </div>

            <div id="insurance-section" style="display:none;" class="field">
                <label><input type="checkbox" name="is_insurance" value="1" <?=($payment && !empty($payment['is_insurance']))?'checked':''?>> Pagado por seguro</label>
                <input type="text" name="insurance_company" placeholder="Nombre compañía (opcional)" value="<?=htmlspecialchars($payment['insurance_company'] ?? '')?>">
            </div>

            <div class="field">
                <label>Convenio (empresa)</label>
                <select name="convenio_id">
                    <option value="">Sin convenio</option>
                <?php foreach (($convenios ?? []) as $cv): ?>
                    <option value="<?=htmlspecialchars($cv['id'])?>" <?=($payment && ($payment['convenio_id']??'')==$cv['id'])?'selected':''?>><?=htmlspecialchars($cv['nombre'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

            <div class="field">
                <label>Odontólogo (al que se le imputa)</label>
            <select name="odontologo_id">
                <option value="">Ninguno</option>
                <?php foreach (($odontologos ?? []) as $od): ?>
                    <option value="<?=htmlspecialchars($od['id'])?>" <?=($payment && ($payment['odontologo_id']??'')==od['id'])?'selected':''?>><?=htmlspecialchars($od['nombre'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

            <div class="field">
            <label>Plan de tratamiento (opcional)</label>
            <select name="plan_tratamiento_id">
                <option value="">Ninguno</option>
                <?php foreach (($planes ?? []) as $pl): ?>
                    <option value="<?=htmlspecialchars($pl['id'])?>" <?=($payment && ($payment['plan_tratamiento_id']??'')==pl['id'])?'selected':''?>><?=htmlspecialchars($pl['nombre_plan'] ?? ('Plan ' . $pl['id']))?> — Paciente ID <?=htmlspecialchars($pl['paciente_id'] ?? '')?></option>
                <?php endforeach; ?>
            </select>
        </div>

        </div> <!-- end finances-details -->

        <?php if ($payment && !empty($payment['id'])): ?>
            <div class="field">
                <label>Estado general</label>
                <select name="estado_general">
                    <?php $eg = ['completo','pendiente_total','pendiente_convenio','rechazado']; foreach($eg as $v): ?>
                        <option value="<?=htmlspecialchars($v)?>" <?=($payment && ($payment['estado_general'] ?? '')==$v)?'selected':''?>><?=htmlspecialchars($v)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Estado del convenio</label>
                <select name="estado_convenio_pago">
                    <?php $ec = ['pendiente_factura','facturado_cobrar','pagado_convenio','rechazado_convenio']; foreach($ec as $v): ?>
                        <option value="<?=htmlspecialchars($v)?>" <?=($payment && ($payment['estado_convenio_pago'] ?? '')==$v)?'selected':''?>><?=htmlspecialchars($v)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="field">
            <label>Fecha pago</label>
            <input type="datetime-local" name="fecha_pago" value="<?= $payment && !empty($payment['fecha_pago']) ? date('Y-m-d\TH:i', strtotime($payment['fecha_pago'])) : '' ?>">
        </div>

        <div style="display:flex;gap:8px;">
            <button class="btn btn--primary" type="submit"><?= $payment && !empty($payment['id']) ? 'Guardar' : 'Registrar' ?></button>
            <a class="btn-secondary" href="?r=finances">Cancelar</a>
        </div>
    </form>
</div>

<script>
// mostrar/ocultar campos de seguro si se marca
document.addEventListener('DOMContentLoaded', function(){
    var checkbox = document.querySelector('input[name="is_insurance"]');
    if (!checkbox) return;
    var companyField = document.querySelector('input[name="insurance_company"]');
    function toggle(){ companyField.style.display = checkbox.checked ? 'block' : 'none'; }
    checkbox.addEventListener('change', toggle);
    toggle();
});

// Autocompletar montos cuando se selecciona una cita o tratamiento y calcular total
document.addEventListener('DOMContentLoaded', function(){
    var citaSel = document.querySelector('select[name="cita_id"]');
    var tratSel = document.querySelector('select[name="tratamiento_id"]');
    var montoCopago = document.querySelector('input[name="monto_copago"]');
    var montoConvenio = document.querySelector('input[name="monto_convenio"]');
    var montoTotal = document.querySelector('input[name="monto"]');
    if (!montoCopago || !montoConvenio || !montoTotal) return;

    function parseNumberStr(v){
        if (typeof v !== 'string') return 0;
        // Permite usar coma o punto como separador decimal para entrada
        v = v.replace(/\./g, ''); // Elimina puntos (separador de miles)
        v = v.replace(/,/g, '.'); // Convierte la coma decimal en punto
        return parseFloat(v) || 0;
    }
    // Formatea a dos decimales, usando coma como separador decimal (formato local)
    function formatDisplay(v){ return parseFloat(v||0).toFixed(2).replace('.',','); }

    function updateTotal(){
        var a = parseNumberStr(montoCopago.value || '0');
        var b = parseNumberStr(montoConvenio.value || '0');
        montoTotal.value = formatDisplay(a + b);
    }

    function setMontoFromTreatment() {
        if (!tratSel) return;
        var opt = tratSel.options[tratSel.selectedIndex];
        var price = opt ? opt.getAttribute('data-price') : null;
        if (price && (!citaSel || !citaSel.value)) { // solo si no hay cita seleccionada
            montoCopago.value = formatDisplay(price);
            updateTotal();
        }
    }

    if (citaSel) {
        citaSel.addEventListener('change', function(){
            var id = citaSel.value;
            if (!id) {
                setMontoFromTreatment();
                return;
            }
            // Llama al nuevo endpoint del controlador
            fetch('?r=finances_cita_total&id=' + encodeURIComponent(id), {credentials: 'same-origin'})
                .then(function(res){ return res.json(); })
                .then(function(data){
                    if (data && data.ok) {
                        var val = parseFloat(data.total || 0).toFixed(2);
                        montoCopago.value = val.replace('.',','); // Muestra la coma decimal
                        updateTotal();
                    } else {
                        setMontoFromTreatment();
                    }
                }).catch(function(){ setMontoFromTreatment(); });
        });
    }

    if (tratSel) {
        tratSel.addEventListener('change', function(){
            if (citaSel && citaSel.value) return;
            setMontoFromTreatment();
        });
    }

    montoCopago.addEventListener('input', updateTotal);
    montoConvenio.addEventListener('input', updateTotal);
    // run initial calculation
    updateTotal();
});
</script>

<script>
// Al seleccionar paciente, cargar datos relacionados (citas, planes, convenios)
document.addEventListener('DOMContentLoaded', function(){
    var pacienteSel = document.querySelector('select[name="paciente_id"]');
    if (!pacienteSel) return;
    var citaSel = document.querySelector('select[name="cita_id"]');
    var planSel = document.querySelector('select[name="plan_tratamiento_id"]');
    var convenioSel = document.querySelector('select[name="convenio_id"]');

    function setLoading(sel, msg) {
        if (!sel) return;
        sel.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = msg || 'Cargando...';
        sel.appendChild(opt);
        sel.disabled = true;
    }

    function setEmpty(sel, msg) {
        if (!sel) return;
        sel.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = msg || 'No disponible';
        sel.appendChild(opt);
        sel.disabled = true;
    }

    function populateCitas(citas) {
        if (!citaSel) return;
        citaSel.innerHTML = '';
    var empty = document.createElement('option');
    empty.value = '';
    empty.textContent = 'Seleccionar cita (opcional)';
        citaSel.appendChild(empty);
    if (!citas || citas.length === 0) { setEmpty(citaSel, 'Sin citas'); return; }
        citas.forEach(function(c){
            var o = document.createElement('option');
            o.value = c.id;
            var f = c.fecha || '';
            // Incluir el ID del tratamiento en la lista de citas si existe
            var trat_info = c.tratamiento_id ? ' (Trat. ID: ' + c.tratamiento_id + ')' : ''; 
            o.textContent = 'ID ' + c.id + ' — ' + f + trat_info;
            citaSel.appendChild(o);
        });
        citaSel.disabled = false;
        // Intentar seleccionar el valor si venía precargado (en edición/error)
        var preselectedId = pacienteSel.form.querySelector('input[name="id"]')?.value ? 
                           pacienteSel.form.querySelector('input[name="cita_id"]')?.value : null;
        if (preselectedId) citaSel.value = preselectedId;
    }

    function populatePlanes(planes) {
        if (!planSel) return;
        planSel.innerHTML = '';
    var empty = document.createElement('option');
    empty.value = '';
    empty.textContent = 'Ninguno';
        planSel.appendChild(empty);
    if (!planes || planes.length === 0) { setEmpty(planSel, 'Sin planes'); return; }
        planes.forEach(function(p){
            var o = document.createElement('option');
            o.value = p.id;
            // Se asume que saldo_pendiente es un float del AJAX
            var saldo = parseFloat(p.saldo_pendiente || 0).toFixed(2).replace('.',',');
            o.textContent = (p.nombre_plan || ('Plan ' + p.id)) + ' — Saldo Pendiente: ' + saldo;
            planSel.appendChild(o);
        });
        planSel.disabled = false;
        var preselectedId = pacienteSel.form.querySelector('input[name="id"]')?.value ? 
                           pacienteSel.form.querySelector('input[name="plan_tratamiento_id"]')?.value : null;
        if (preselectedId) planSel.value = preselectedId;
    }

    function populateConvenios(convs) {
        if (!convenioSel) return;
        convenioSel.innerHTML = '';
    var empty = document.createElement('option');
    empty.value = '';
    empty.textContent = 'Sin convenio';
        convenioSel.appendChild(empty);
    if (!convs || convs.length === 0) { setEmpty(convenioSel, 'Sin convenios'); return; }
        convs.forEach(function(c){
            var o = document.createElement('option');
            o.value = c.id;
            var text = c.nombre || ('Convenio ' + c.id);
            if (c.numero_poliza) text += ' — Póliza: ' + c.numero_poliza;
            o.textContent = text;
            convenioSel.appendChild(o);
        });
        convenioSel.disabled = false;
        
        var preselectedId = pacienteSel.form.querySelector('input[name="id"]')?.value ? 
                           pacienteSel.form.querySelector('input[name="convenio_id"]')?.value : null;
        
        // Si no hay valor pre-seleccionado (es decir, formulario nuevo) y solo hay uno, seleccionarlo
        if (!preselectedId && convs.length === 1) { 
            convenioSel.value = convs[0].id; 
        } else if (preselectedId) {
             convenioSel.value = preselectedId;
        }

        // Llamar a la función de visibilidad de seguro después de poblar/seleccionar
        toggleInsuranceVisibility(); 
    }

    function fetchPatient(pid) {
        var details = document.getElementById('finances-details');
        if (!pid) {
            // sin paciente: ocultar detalles y dejar selects en estado inicial (deshabilitar)
            if (details) details.style.display = 'none';
            if (citaSel) { setEmpty(citaSel, 'Seleccione paciente'); }
            if (planSel) { setEmpty(planSel, 'Seleccione paciente'); }
            if (convenioSel) { setEmpty(convenioSel, 'Seleccione paciente'); }
            // hide insurance section
            var ins = document.getElementById('insurance-section'); if (ins) ins.style.display = 'none';
            return;
        }
        
        // CORRECCIÓN: Mostrar la sección de detalles inmediatamente después de seleccionar paciente
        if (details) details.style.display = 'block';

        if (citaSel) setLoading(citaSel, 'Cargando citas...');
        if (planSel) setLoading(planSel, 'Cargando planes...');
        if (convenioSel) setLoading(convenioSel, 'Cargando convenios...');
        
        // Llama al nuevo endpoint del controlador
        fetch('?r=finances_patient_data&patient_id=' + encodeURIComponent(pid), {credentials: 'same-origin'})
            .then(function(res){ return res.json(); })
            .then(function(data){
                if (!data || !data.ok) {
                    console.error('Error al cargar datos del paciente', data);
                    if (citaSel) setEmpty(citaSel, '-- error cargando --');
                    if (planSel) setEmpty(planSel, '-- error cargando --');
                    if (convenioSel) setEmpty(convenioSel, '-- error cargando --');
                    return;
                }
                populateCitas(data.citas || []);
                populatePlanes(data.planes || []);
                populateConvenios(data.convenios || []);
                // La visibilidad del seguro se llama dentro de populateConvenios
            }).catch(function(e){
                console.error('Error de red/API al cargar datos del paciente', e);
                if (citaSel) setEmpty(citaSel, 'Error de red');
                if (planSel) setEmpty(planSel, 'Error de red');
                if (convenioSel) setEmpty(convenioSel, 'Error de red');
            });
    }

    pacienteSel.addEventListener('change', function(){ fetchPatient(pacienteSel.value); });
    // si ya hay paciente seleccionado al cargar (editar/error), cargar sus datos
    if (pacienteSel.value) { fetchPatient(pacienteSel.value); }
});
</script>

<script>
// Mostrar/ocultar sección de seguro según selección de tipo de pago o convenio
// Se necesita que esta función esté definida globalmente para ser usada desde populateConvenios
function toggleInsuranceVisibility() {
    var convenio = document.querySelector('select[name="convenio_id"]');
    var tipo = document.querySelector('select[name="tipo_pago"]');
    var section = document.getElementById('insurance-section');
    if (!section) return;
    var show = false;
    // Mostrar si hay un convenio seleccionado
    if (convenio && convenio.value) show = true;
    // Mostrar si el tipo de pago es 'copago_seguro'
    if (tipo && tipo.value === 'copago_seguro') show = true;
    section.style.display = show ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function(){
    var convenioSel = document.querySelector('select[name="convenio_id"]');
    var tipoSel = document.querySelector('select[name="tipo_pago"]');
    if (convenioSel) convenioSel.addEventListener('change', toggleInsuranceVisibility);
    if (tipoSel) tipoSel.addEventListener('change', toggleInsuranceVisibility);
    
    // inicial
    toggleInsuranceVisibility();
    
    // mantén la lógica de mostrar el campo de nombre de compañía cuando se marca el checkbox
    var checkbox = document.querySelector('input[name="is_insurance"]');
    if (checkbox) {
        var companyField = document.querySelector('input[name="insurance_company"]');
        function toggleCompany(){ if (companyField) companyField.style.display = checkbox.checked ? 'block' : 'none'; }
        checkbox.addEventListener('change', toggleCompany);
        toggleCompany();
    }
});
</script>
