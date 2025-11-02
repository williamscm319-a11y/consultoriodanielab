<?php
$budget = $budget ?? null;
$patients = $patients ?? [];
$treatments = $treatments ?? [];
$csrf = $csrf ?? '';
$action = $action ?? '';
?>
<link rel="stylesheet" href="/consultoriodb/assets/css/modules/budgets.css">

<div class="budgets-container">
    <h2><?= $budget ? 'Editar presupuesto' : 'Nuevo presupuesto' ?></h2>

    <div class="budgets-form">
        <form method="post" action="?r=<?=htmlspecialchars($action)?>">
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
            <?php if ($budget): ?>
                <input type="hidden" name="id" value="<?=htmlspecialchars($budget['id'])?>">
            <?php endif; ?>

            <div class="field">
                <label>Paciente</label>
                <select name="paciente_id" required>
                    <option value="">-- seleccionar --</option>
                    <?php foreach ($patients as $pt): ?>
                        <option value="<?=htmlspecialchars($pt['id'])?>" <?=($budget && $budget['paciente_id']==$pt['id'])?'selected':''?>>
                            <?=htmlspecialchars($pt['nombre'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Items del presupuesto</label>
                <div class="table-wrapper">
                    <table class="items-table" id="items-table">
                        <thead>
                            <tr>
                                <th>Tratamiento</th>
                                <th>Cantidad</th>
                                <th>Precio unitario</th>
                                <th>Subtotal</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($budget['items'])): foreach ($budget['items'] as $it): ?>
                            <tr>
                                <td>
                                    <select name="tratamiento_id[]">
                                        <option value="">-- seleccionar --</option>
                                        <?php foreach ($treatments as $t): ?>
                                            <option value="<?=htmlspecialchars($t['id'])?>" <?=($it['tratamiento_id']==$t['id'])?'selected':''?>>
                                                <?=htmlspecialchars($t['nombre'])?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="cantidad[]" value="<?=htmlspecialchars($it['cantidad'])?>" min="1">
                                </td>
                                <td>
                                    <input type="text" name="precio_unitario[]" value="<?=htmlspecialchars($it['precio_unitario'])?>">
                                </td>
                                <td class="subtotal"><?=htmlspecialchars(number_format((float)($it['subtotal'] ?? 0),2,',','.'))?></td>
                                <td>
                                    <button type="button" class="action-btn action-remove remove-item">Eliminar</button>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr>
                                <td>
                                    <select name="tratamiento_id[]">
                                        <option value="">-- seleccionar --</option>
                                        <?php foreach ($treatments as $t): ?>
                                            <option value="<?=htmlspecialchars($t['id'])?>"><?=htmlspecialchars($t['nombre'])?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="cantidad[]" value="1" min="1">
                                </td>
                                <td>
                                    <input type="text" name="precio_unitario[]" value="0.00">
                                </td>
                                <td class="subtotal">0,00</td>
                                <td>
                                    <button type="button" class="action-btn action-remove remove-item">Eliminar</button>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="add-item-wrapper">
                    <button type="button" class="btn btn-secondary" id="add-item">+ Agregar item</button>
                </div>
            </div>

            <div class="total-row">
                <span class="label">Total del presupuesto:</span>
                <span class="value" id="total-display"><?=htmlspecialchars(number_format((float)($budget['total'] ?? 0),2,',','.'))?></span>
            </div>

            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= $budget ? 'Guardar cambios' : 'Crear presupuesto' ?></button>
                <a class="btn btn-secondary" href="?r=budgets">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('click', function(e){
    if (e.target && e.target.id === 'add-item') {
        var table = document.querySelector('#items-table tbody');
        var row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select name="tratamiento_id[]">
                    <option value="">-- seleccionar --</option>
                    <?php foreach ($treatments as $t): ?>
                    <option value="<?=htmlspecialchars($t['id'])?>"><?=htmlspecialchars($t['nombre'])?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td>
                <input type="number" name="cantidad[]" value="1" min="1">
            </td>
            <td>
                <input type="text" name="precio_unitario[]" value="0.00">
            </td>
            <td class="subtotal">0,00</td>
            <td>
                <button type="button" class="action-btn action-remove remove-item">Eliminar</button>
            </td>
        `;
        table.appendChild(row);
    }
    
    if (e.target && e.target.classList && e.target.classList.contains('remove-item')) {
        var tr = e.target.closest('tr');
        if (tr) {
            tr.parentNode.removeChild(tr);
            updateTotals();
        }
    }
});

function updateTotals(){
    var rows = document.querySelectorAll('#items-table tbody tr');
    var total = 0;
    
    rows.forEach(function(r){
        var qty = parseFloat((r.querySelector('input[name="cantidad[]"]') || {value:0}).value) || 0;
        var price = parseFloat(((r.querySelector('input[name="precio_unitario[]"]') || {value:0}).value+'').replace(',', '.')) || 0;
        var sub = qty * price;
        total += sub;
        
        var cell = r.querySelector('.subtotal');
        if (cell) cell.textContent = sub.toFixed(2).replace('.',',');
    });
    
    document.getElementById('total-display').textContent = total.toFixed(2).replace('.',',');
}

document.addEventListener('input', function(e){
    if (e.target && (e.target.name === 'cantidad[]' || e.target.name === 'precio_unitario[]')) {
        updateTotals();
    }
});

// Calcular totales al cargar
updateTotals();
</script>