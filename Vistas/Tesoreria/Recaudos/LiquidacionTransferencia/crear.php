<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
<input type="hidden" value="<?= htmlspecialchars((string) $data['modo'], ENT_QUOTES, 'UTF-8') ?>" ref="modo">
<div class="d-flex align-items-center barra-estado">
    <p class="m-0 ms-2" style="flex: 1 1 auto;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div class="d-flex">
    <div class="form-control" style="flex: 0 0 9.5rem;">
        <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" class="text-center" v-model="strFecha">
    </div>
    <div class="form-control w-15">
        <label class="form-label text-nowrap">Causación contable<span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="strCausacion">
            <option value="1">Sí</option>
            <option value="2">No</option>
        </select>
    </div>
    <div class="form-control w-15">
        <label class="form-label text-nowrap">Medio de pago<span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="strMedioPago">
            <option value="CSF">CSF</option>
            <option value="SSF">SSF</option>
        </select>
    </div>
    <div class="form-control w-fill">
        <label class="form-label">Tercero<span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25 me-1 colordobleclik" title="Doble clic para buscar el tercero" :value="objTercero.codigo" @dblclick="abrirModal('terceros')" autocomplete="off" readonly>
            <input type="text" :value="objTercero.nombre" :title="objTercero.nombre" disabled>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="3" v-model="strConcepto"></textarea>
</div>
<?php require __DIR__.'/_detalle.php'; ?>
<?php footerAdmin($data); ?>
