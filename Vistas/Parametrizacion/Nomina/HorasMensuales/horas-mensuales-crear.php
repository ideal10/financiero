<?php headerAdmin($data); ?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="txtValor">
    </div>
</div>
<?php footerAdmin($data); ?>