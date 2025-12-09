<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de solicitud <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="date" v-model="strFecha">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
            <input  type="date" :value="strFecha" disabled>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha registro:</label>
            <input  type="text" disabled :value="objProyecto.fecha_registro">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de actualizacion:</label>
            <input  type="text" disabled :value="objProyecto.fecha_actualizacion">
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>