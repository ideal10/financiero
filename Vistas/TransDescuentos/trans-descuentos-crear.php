<?php headerAdmin($data); ?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label" for="">Tipo de descuento:</label>
        <select v-model="selectDescuento">
            <option value="">Seleccione</option>
            <option value="1">Por pronto pago</option>
        </select>
    </div>
    <div v-if="selectDescuento != '' && selectDescuento == 1" class="form-control">
        <label class="form-label">Fecha límite <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="strFecha">
    </div>
    <div v-if="selectDescuento != ''" class="form-control">
        <label class="form-label">Porcentaje <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intPorcentaje">
    </div>
</div>
<?php footerAdmin($data); ?>
