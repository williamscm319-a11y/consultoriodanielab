<?php $patient = $patient ?? null; $action = $action ?? 'store'; ?>
<h2><?= $patient ? 'Editar paciente' : 'Nuevo paciente' ?></h2>
<form method="post" action="?r=patients_<?= $action ?>" style="max-width:900px;margin-top:12px;">
    <?php if ($patient): ?><input type="hidden" name="id" value="<?=htmlspecialchars($patient['id'])?>"><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf ?? '')?>">

    <!-- I. Datos de Filiación -->
    <fieldset style="border:1px solid #eee;padding:12px;border-radius:8px;margin-bottom:12px;">
        <legend style="font-weight:700;padding:0 6px;">I. Datos de Filiación</legend>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <div>
                <label>Nombre completo</label>
                <input type="text" name="nombre" value="<?=htmlspecialchars($patient['nombre'] ?? '')?>" required style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Fecha de nacimiento</label>
                <input type="date" name="fecha_nacimiento" value="<?=htmlspecialchars($patient['fecha_nacimiento'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Documento (DNI/Cédula)</label>
                <input type="text" name="documento" value="<?=htmlspecialchars($patient['documento'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Sexo / Género</label>
                <select name="sexo" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
                    <option value="">--</option>
                    <option value="F" <?= (isset($patient['sexo']) && $patient['sexo']==='F')?'selected':'' ?>>Femenino</option>
                    <option value="M" <?= (isset($patient['sexo']) && $patient['sexo']==='M')?'selected':'' ?>>Masculino</option>
                    <option value="O" <?= (isset($patient['sexo']) && $patient['sexo']==='O')?'selected':'' ?>>Otro</option>
                </select>
            </div>
            <div>
                <label>Teléfono móvil</label>
                <input type="text" name="telefono_movil" value="<?=htmlspecialchars($patient['telefono_movil'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Teléfono fijo</label>
                <input type="text" name="telefono_fijo" value="<?=htmlspecialchars($patient['telefono_fijo'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Teléfono (principal)</label>
                <input type="text" name="telefono" value="<?=htmlspecialchars($patient['telefono'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div style="grid-column:1/3;">
                <label>Dirección</label>
                <input type="text" name="direccion" value="<?=htmlspecialchars($patient['direccion'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Correo electrónico</label>
                <input type="email" name="email" value="<?=htmlspecialchars($patient['email'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Ocupación</label>
                <input type="text" name="ocupacion" value="<?=htmlspecialchars($patient['ocupacion'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Contacto de emergencia (nombre)</label>
                <input type="text" name="contacto_nombre" value="<?=htmlspecialchars($patient['contacto_nombre'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Contacto de emergencia (teléfono)</label>
                <input type="text" name="contacto_telefono" value="<?=htmlspecialchars($patient['contacto_telefono'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
        </div>
    </fieldset>

    <!-- II. Datos Clínicos Odontológicos -->
    <fieldset style="border:1px solid #eee;padding:12px;border-radius:8px;margin-bottom:12px;">
        <legend style="font-weight:700;padding:0 6px;">II. Datos Clínicos Odontológicos</legend>
        <div style="display:grid;grid-template-columns:1fr;gap:10px;">
            <div>
                <label>Motivo de la consulta</label>
                <input type="text" name="motivo_consulta" value="<?=htmlspecialchars($patient['motivo_consulta'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div style="display:flex;gap:10px;">
                <div style="flex:1;"><label>Fecha última visita</label><input type="date" name="fecha_ultima_visita" value="<?=htmlspecialchars(substr($patient['fecha_ultima_visita'] ?? '',0,10))?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec"></div>
                <div style="flex:1;"><label>Antecedentes dentales</label><input type="text" name="antecedentes_dentales" value="<?=htmlspecialchars($patient['antecedentes_dentales'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec"></div>
            </div>
            <div>
                <label>Hábitos de higiene bucal</label>
                <input type="text" name="habitos_higiene" value="<?=htmlspecialchars($patient['habitos_higiene'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Hábitos nocivos</label>
                <input type="text" name="habitos_nocivos" value="<?=htmlspecialchars($patient['habitos_nocivos'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Seguro / Plan de cobertura</label>
                <input type="text" name="seguro" value="<?=htmlspecialchars($patient['seguro'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Odontograma</label>
                <div style="display:flex;gap:8px;align-items:center;margin-top:6px;">
                    <select id="odontograma-type" style="padding:8px;border-radius:6px;border:1px solid #ececec">
                        <option value="adult">Adulto</option>
                        <option value="child">Niño</option>
                    </select>
                    <button type="button" id="odontograma-reset" class="btn btn-secondary">Reset</button>
                </div>
                    <div style="margin-top:10px;border:1px dashed #e6e6ee;padding:8px;border-radius:6px;min-height:120px;"> 
                        <canvas id="odontograma-canvas-canvas" width="648" height="320" style="width:100%;height:auto;display:block;background:#fff"></canvas>
                    </div>
                <input type="hidden" name="odontograma" id="odontograma-input" value='<?=htmlspecialchars($patient['odontograma'] ?? '')?>'>
                    <!-- Librería odontograma (copiada en assets/odontograma/js/) -->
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
                    <!-- Adaptador que sincroniza engine <-> formulario -->
                    <script src="/consultoriodb/assets/js/odontograma-adapter.js"></script>
            </div>
        </div>
    </fieldset>

    <!-- III. Datos Clínicos Médicos (Anamnesis) -->
    <fieldset style="border:1px solid #eee;padding:12px;border-radius:8px;margin-bottom:12px;">
        <legend style="font-weight:700;padding:0 6px;">III. Datos Clínicos Médicos (Anamnesis)</legend>
        <div style="display:grid;grid-template-columns:1fr;gap:8px;">
            <div>
                <label>Estado de salud general</label>
                <input type="text" name="estado_salud_general" value="<?=htmlspecialchars($patient['estado_salud_general'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Alergias conocidas</label>
                <div id="alergias-container" style="min-height:42px;display:flex;flex-wrap:wrap;gap:6px;padding:6px;border-radius:6px;border:1px solid #ececec;background:#fff">
                    <?php
                    $existing = [];
                    if (!empty($patient['alergias'])) {
                        $parts = preg_split('/[,;\n]+/', $patient['alergias']);
                        foreach ($parts as $p) { $s = trim($p); if ($s !== '') $existing[] = $s; }
                    }
                    foreach ($existing as $e): ?>
                        <span class="tag" style="display:inline-flex;align-items:center;background:#f3f0ff;color:#3b1e79;padding:6px 10px;border-radius:999px;margin:4px 6px 4px 0;font-size:13px">
                            <span style="margin-right:8px"><?=htmlspecialchars($e)?></span>
                            <button type="button" class="tag-remove" aria-label="Eliminar" style="background:transparent;border:0;color:inherit;font-weight:700;cursor:pointer;">×</button>
                            <input type="hidden" name="alergias[]" value="<?=htmlspecialchars($e)?>">
                        </span>
                    <?php endforeach; ?>
                    <input id="alergia-input" type="text" placeholder="Agregar alergia y presionar Enter o +" style="flex:0 0 260px;padding:8px;border-radius:6px;border:1px solid #ececec;">
                    <button type="button" id="add-alergia" class="btn btn--secondary" style="margin-left:6px">+</button>
                </div>
                <small style="color:#666;display:block;margin-top:6px">Agrega cada alergia por separado; puedes eliminar con la '×'. También puedes pegar varias separadas por comas y presionar '+'.</small>
            </div>
            <script>
            (function(){
                var container = document.getElementById('alergias-container');
                var input = document.getElementById('alergia-input');
                var addBtn = document.getElementById('add-alergia');
                function createTag(value){
                    value = value.trim(); if(!value) return;
                    // evitar duplicados
                    var existing = container.querySelectorAll('input[name="alergias[]"]');
                    for(var i=0;i<existing.length;i++){ if(existing[i].value.toLowerCase()===value.toLowerCase()) return; }
                    var span = document.createElement('span');
                    span.className = 'tag';
                    span.style.cssText = 'display:inline-flex;align-items:center;background:#f3f0ff;color:#3b1e79;padding:6px 10px;border-radius:999px;margin:4px 6px 4px 0;font-size:13px';
                    var txt = document.createElement('span'); txt.textContent = value; txt.style.marginRight = '8px';
                    var btn = document.createElement('button'); btn.type='button'; btn.className='tag-remove'; btn.setAttribute('aria-label','Eliminar'); btn.style.cssText='background:transparent;border:0;color:inherit;font-weight:700;cursor:pointer;'; btn.textContent='×';
                    btn.addEventListener('click', function(){ container.removeChild(span); });
                    var hidden = document.createElement('input'); hidden.type='hidden'; hidden.name='alergias[]'; hidden.value = value;
                    span.appendChild(txt); span.appendChild(btn); span.appendChild(hidden);
                    // insert before the input field
                    container.insertBefore(span, input);
                }
                addBtn.addEventListener('click', function(){ var v = input.value; if(!v) return; var parts = v.split(/[,;\n]+/).map(function(s){return s.trim();}).filter(function(s){return s.length>0}); parts.forEach(function(p){ createTag(p); }); input.value=''; input.focus(); });
                input.addEventListener('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); addBtn.click(); } if(e.key === ','){ /* let user type commas */ } });
                // allow paste of multiple items
                input.addEventListener('paste', function(e){ var pasted = (e.clipboardData || window.clipboardData).getData('text'); if(pasted && /[,;\n]/.test(pasted)){ e.preventDefault(); var parts = pasted.split(/[,;\n]+/).map(function(s){return s.trim();}).filter(function(s){return s.length>0}); parts.forEach(function(p){ createTag(p); }); input.value=''; } });
            })();
            </script>
            <div>
                <label>Enfermedades sistémicas</label>
                <input type="text" name="enfermedades" value="<?=htmlspecialchars($patient['enfermedades'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Medicamentos actuales</label>
                <input type="text" name="medicamentos" value="<?=htmlspecialchars($patient['medicamentos'] ?? '')?>" style="width:100%;padding:8px;border-radius:6px;border:1px solid #ececec">
            </div>
            <div>
                <label>Embarazo / Lactancia</label>
                <select name="embarazo" style="padding:8px;border-radius:6px;border:1px solid #ececec">
                    <option value="no" <?= (isset($patient['embarazo']) && $patient['embarazo']==='no')?'selected':'' ?>>No</option>
                    <option value="si" <?= (isset($patient['embarazo']) && $patient['embarazo']==='si')?'selected':'' ?>>Sí</option>
                    <option value="desconocido" <?= (isset($patient['embarazo']) && $patient['embarazo']==='desconocido')?'selected':'' ?>>Desconocido</option>
                </select>
            </div>
        </div>
    </fieldset>

            <div style="display:flex;gap:8px;margin-top:12px;"><button class="btn btn--primary" type="submit">Guardar</button><a class="btn btn-secondary" href="?r=patients">Cancelar</a></div>
</form>

<!-- Se eliminó la inclusión de assets/js/odontograma.js para usar sólo la librería descargada y el adaptador -->
