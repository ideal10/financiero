<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Motivo de retiro <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtMotivo">
    </div>
</div>
<?php footerAdmin($data); ?>

