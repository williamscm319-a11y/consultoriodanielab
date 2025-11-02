<div class="page">
  <div class="card">
    <h1>Nuevo Odontólogo</h1>

    <?php if (!empty($errors)): foreach($errors as $err): ?>
      <div class="alert alert-danger"><?=htmlspecialchars($err)?></div>
    <?php endforeach; endif; ?>

    <form method="post" action="?r=dentists_store" class="login-form" novalidate>
      <div class="form-group">
        <label>Nombre</label>
        <input type="text" name="name" value="<?=htmlspecialchars($dentist['name'] ?? '')?>" required>
      </div>
      <div class="form-group">
        <label>Especialidad</label>
        <input type="text" name="specialty" value="<?=htmlspecialchars($dentist['specialty'] ?? '')?>">
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?=htmlspecialchars($dentist['email'] ?? '')?>">
      </div>
      <div class="form-group">
        <label>Teléfono</label>
        <input type="text" name="phone" value="<?=htmlspecialchars($dentist['phone'] ?? '')?>">
      </div>
      <div class="form-group">
        <button class="btn-primary" type="submit">Guardar</button>
        <a href="?r=dentists" class="btn--secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>
