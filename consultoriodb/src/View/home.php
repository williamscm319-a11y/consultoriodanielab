<h1>Panel - Consultorio Dental</h1>
<br>
<!-- Tarjetas resumen -->
<?php $m = $metrics ?? ['total_patients'=>0,'pending_appointments'=>0,'income_month'=>0]; ?>
<div class="home-cards">
    <div class="card-small card-accent">
        <h3>Pacientes</h3>
        <p><?=intval($m['total_patients'])?> registrados</p>
    </div>
    <div class="card-small">
        <h3>Citas pendientes</h3>
        <p><?=intval($m['pending_appointments'])?> en cola</p>
    </div>
    <?php if (($role ?? '') === 'developer' || ($role ?? '')==='recepcionista'): ?>
    <div class="card-small card-accent-2">
        <h3>Ingresos (mes)</h3>
        <p>$<?=number_format($m['income_month'],2)?></p>
    </div>
    <?php endif; ?>
</div>

<!-- Nuevos widgets: proximas citas, grafico ingresos, agendar cita, alertas seguimiento -->
<div class="home-widgets" style="margin-top:22px;display:grid;grid-template-columns:2fr 1.2fr;gap:18px;align-items:start">
    <div class="left-widgets">
        <div class="widget card">
            <div class="widget-header"><h3>Próximas Citas</h3><a class="nav-pill" href="?r=appointments">Ver todas</a></div>
            <div class="widget-body">
                <?php if (!empty($upcoming_appointments) && is_array($upcoming_appointments)): ?>
                    <ul class="appointments-list">
                        <?php foreach ($upcoming_appointments as $appt): ?>
                            <li style="display:flex; justify-content:space-between; align-items:center; border-bottom: 1px solid #eee; padding: 10px 0;">
                                <div class="time" style="font-weight:bold; color:var(--violet); min-width: 60px;"><?=htmlspecialchars($appt['time'] ?? date('H:i', strtotime($appt['datetime'] ?? 'now'))) ?></div>
                                <div class="details" style="flex-grow:1; margin-left: 15px;">
                                    <strong><?=htmlspecialchars($appt['patient_name'] ?? '--')?></strong>
                                </div>
                                <a href="?r=patient_view&id=<?=urlencode($appt['patient_id'] ?? '')?>" class="action-btn" style="color:#555; text-decoration:none;">Ir a ficha &gt;</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="text-align:center; padding:20px;">¡Agenda limpia por ahora! No hay citas próximas.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="widget card" style="margin-top:14px;">
            <div class="widget-header"><h3>Gráfico de Ingresos (mes)</h3><a class="nav-pill" href="?r=reports">Detalles</a></div>
            <div class="widget-body">
                <!-- gráfico simple inline SVG (placeholder) -->
                <div class="income-chart">
                    <svg width="100%" height="80" viewBox="0 0 200 80" preserveAspectRatio="none" aria-hidden="true">
                        <polyline fill="none" stroke="#8e55d8" stroke-width="3" points="0,60 30,48 60,40 90,34 120,26 150,20 180,14 200,10" />
                    </svg>
                    <div class="chart-legend"><span class="dot" style="background:var(--violet)"></span>Ingresos</div>
                </div>
            </div>
        </div>
    </div>

    <aside class="right-widgets">
        <div class="widget card">
            <div class="widget-header"><h3>Acción rápida</h3></div>
            <div class="widget-body" style="display:flex;flex-direction:column;gap:10px;align-items:stretch">
                <a href="?r=appointments_create" class="btn btn--primary" style="text-align:center">Agendar Cita</a>
                <div class="follow-up">
                    <h4>Alertas de Seguimiento</h4>
                    <?php if (!empty($follow_up_alerts) && is_array($follow_up_alerts)): ?>
                        <ul class="follow-list">
                            <?php foreach ($follow_up_alerts as $a): ?>
                                <li style="border-bottom: 1px dotted #eee; padding: 8px 0;">
                                    <span style="font-weight:bold;">
                                        <a href="?r=patient_view&id=<?=urlencode($a['patient_id'] ?? '')?>" style="color:inherit;text-decoration:none"><?=htmlspecialchars($a['patient_name'] ?? '')?></a>
                                    </span>
                                    necesita <strong><?=htmlspecialchars($a['last_visit'] ? 'Control' : 'Revisión')?></strong>
                                    <span class="time-ago" style="color:#d9534f; float:right; font-size:0.9em;"><?=htmlspecialchars($a['since'] ?? '')?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="text-align:center; padding:10px;">Todo al día. Buen trabajo.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </aside>
</div>

<h2 style="margin-top:18px">Últimos pacientes</h2>
<?php if (empty($patients)): ?>
    <p>No hay pacientes aún.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Nombre</th><th>Documento</th><th>Teléfono</th></tr></thead>
        <tbody>
        <?php foreach ($patients as $p): ?>
            <tr>
                <td><?=htmlspecialchars($p['nombre'])?></td>
                <td><?=htmlspecialchars($p['documento'])?></td>
                <td><?=htmlspecialchars($p['telefono'])?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
