<?php $q = $_GET['q'] ?? ''; ?>
<div class="header-search" style="display:flex;align-items:center;gap:8px;">
    <form method="get" action="" style="display:flex;gap:8px;align-items:center;">
        <input type="hidden" name="r" value="patients">
    <input type="text" name="q" value="<?=htmlspecialchars($q)?>" placeholder="Buscar pacientes..." class="search-input">
    <button class="btn btn-secondary" type="submit">Buscar</button>
    </form>
</div>
