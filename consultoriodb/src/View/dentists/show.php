<div class="page">
  <div class="card">
    <div class="content-header">
      <div>
        <h1><?=htmlspecialchars($dentist['name'] ?? '')?></h1>
        <p class="muted"><?=htmlspecialchars($dentist['specialty'] ?? '')?></p>
      </div>
      <div>
        <a href="?r=dentists_edit&id=<?=urlencode($dentist['id'])?>" class="action-edit">Editar</a>
        <a href="?r=dentists_delete&id=<?=urlencode($dentist['id'])?>" class="action-delete" onclick="return confirm('Eliminar odontólogo?');">Eliminar</a>
      </div>
    </div>

    <div class="form-group"><strong>Email:</strong> <?=htmlspecialchars($dentist['email'] ?? '—')?></div>
    <div class="form-group"><strong>Teléfono:</strong> <?=htmlspecialchars($dentist['phone'] ?? '—')?></div>

    <div style="margin-top:12px"><a href="?r=dentists" class="btn--secondary">Volver</a></div>
  </div>
</div>
