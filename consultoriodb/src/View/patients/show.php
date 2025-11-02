<?php $patient = $patient ?? null; ?>
<h2>Ver paciente</h2>
<?php if (!$patient): ?>
    <p>Paciente no encontrado.</p>
<?php else: ?>
    <?php
    // Mapeo de campos a etiquetas legibles
    $labels = [
        'nombre' => 'Nombre completo',
        'documento' => 'Documento',
        'telefono' => 'Teléfono (principal)',
        'telefono_movil' => 'Teléfono móvil',
        'telefono_fijo' => 'Teléfono fijo',
        'email' => 'Correo electrónico',
        'fecha_nacimiento' => 'Fecha de nacimiento',
        'sexo' => 'Sexo / Género',
        'direccion' => 'Dirección',
        'ocupacion' => 'Ocupación',
        'contacto_nombre' => 'Contacto de emergencia (nombre)',
        'contacto_telefono' => 'Contacto de emergencia (teléfono)',
        'motivo_consulta' => 'Motivo de la consulta',
        'fecha_ultima_visita' => 'Fecha última visita',
        'antecedentes_dentales' => 'Antecedentes dentales',
        'habitos_higiene' => 'Hábitos de higiene bucal',
        'habitos_nocivos' => 'Hábitos nocivos',
        'estado_salud_general' => 'Estado de salud general',
        'alergias' => 'Alergias',
        'enfermedades' => 'Enfermedades sistémicas',
        'medicamentos' => 'Medicamentos actuales',
        'embarazo' => 'Embarazo / Lactancia',
        'seguro' => 'Seguro / Plan',
        'odontograma' => 'Odontograma (JSON)'
    ];
    ?>

    <div style="display:grid;grid-template-columns:1fr 520px;gap:20px;align-items:start;">
        <div>
            <div style="background:#fff;border:1px solid #eee;padding:12px;border-radius:8px;">
                <h3 style="margin-top:0"><?=htmlspecialchars($patient['nombre'])?></h3>
                <table style="width:100%;border-collapse:collapse;">
                    <?php foreach ($labels as $field => $label):
                        if ($field === 'odontograma') continue; // lo mostramos a la derecha
                        $val = $patient[$field] ?? null;
                        // formateos sencillos
                        if ($val === null || $val === '') $display = '<em style="color:#777">(vacío)</em>';
                        else if (strpos($field, 'fecha') !== false) $display = htmlspecialchars(substr($val,0,10));
                        else if ($field === 'alergias') {
                            // mostrar como lista de chips
                            $parts = preg_split('/[,;\n]+/', $val);
                            $chips = array_filter(array_map('trim', $parts));
                            if (empty($chips)) $display = '<em style="color:#777">(vacío)</em>';
                            else {
                                $html = '';
                                foreach ($chips as $c) {
                                    $html .= '<span style="display:inline-block;background:#f3f0ff;color:#3b1e79;padding:6px 10px;border-radius:999px;margin:4px 6px 4px 0;font-size:13px;">' . htmlspecialchars($c) . '</span>';
                                }
                                $display = $html;
                            }
                        } else $display = nl2br(htmlspecialchars($val));
                    ?>
                    <tr>
                        <td style="padding:8px;border-bottom:1px solid #f3f3f3;width:38%;font-weight:600;"><?= $label ?></td>
                        <td style="padding:8px;border-bottom:1px solid #f3f3f3;"><?= $display ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <p style="margin-top:12px;">
                    <?php if (($_SESSION['user_role'] ?? '') !== 'recepcionista'): ?>
                        <a class="nav-pill" href="?r=patients_edit&id=<?=urlencode($patient['id'])?>">Editar</a>
                    <?php endif; ?>
                    <a class="nav-pill" href="?r=patients">Volver</a>
                </p>
            </div>
        </div>

        <div>
            <div style="background:#fff;border:1px solid #eee;padding:12px;border-radius:8px;">
                <h4 style="margin:0 0 8px 0">Odontograma</h4>
                <div style="margin-top:8px;border:1px dashed #e6e6ee;padding:8px;border-radius:6px;min-height:120px;">
                    <canvas id="odontograma-canvas-canvas" width="648" height="320" style="width:100%;height:auto;background:#fff"></canvas>
                </div>
                <input type="hidden" id="odontograma-input" value='<?=htmlspecialchars($patient['odontograma'] ?? '')?>'>
                <h5 style="margin-top:12px">JSON (raw)</h5>
                <pre style="max-height:200px;overflow:auto;background:#f8f8fb;border:1px solid #eee;padding:8px;border-radius:6px;font-size:12px;"><?=htmlspecialchars($patient['odontograma'] ?? '')?></pre>
            </div>
        </div>
    </div>

    <!-- Cargar scripts del odontograma y adaptador (mismos que en form) -->
    <script src="/consultoriodb/assets/odontograma/js/constants.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/settings.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/rect.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/damage.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/textBox.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/tooth.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/menuItem.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/renderer.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/odontogramaGenerator.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/collisionHandler.js"></script>
    <script src="/consultoriodb/assets/odontograma/js/engine.js"></script>
    <script src="/consultoriodb/assets/js/odontograma-adapter.js"></script>
<?php endif; ?>
