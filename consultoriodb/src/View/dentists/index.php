<div class="page">
  <div class="card">
    <div class="content-header">
      <div>
        <h1>Odontólogos</h1>
        <p class="muted">Listado de odontólogos registrados en el sistema.</p>
      </div>
      <div>
        <a href="?r=dentists_create" class="btn-create">Nuevo Odontólogo</a>
      </div>
    </div>

    <?php if (empty($dentists)): ?>
      <div class="muted">No hay odontólogos registrados.</div>
    <?php else: ?>
      <table class="table">
        <thead><tr><th>Nombre</th><th>Especialidad</th><th>Email</th><th>Teléfono</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($dentists as $d): ?>
            <tr>
              <td><?=htmlspecialchars($d['name'] ?? '')?></td>
              <td><?=htmlspecialchars($d['specialty'] ?? '')?></td>
              <td><?=htmlspecialchars($d['email'] ?? '')?></td>
              <td><?=htmlspecialchars($d['phone'] ?? '')?></td>
              <td>
                <a class="btn--secondary" href="?r=dentists_show&id=<?=urlencode($d['id'])?>">Ver</a>
                <a class="action-edit" href="?r=dentists_edit&id=<?=urlencode($d['id'])?>">Editar</a>
                <a class="action-delete" href="?r=dentists_delete&id=<?=urlencode($d['id'])?>" onclick="return confirm('Eliminar odontólogo?');">Eliminar</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
