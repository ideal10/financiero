<?php headerAdmin($data); ?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center" v-model="intCodigo" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombre">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Concepto contable<span class="text-danger fw-bolder">*</span></label>
            <select v-model="txtSelectConceptoContable">
                <option value="0">Seleccione concepto</option>
                <option v-for="concepto in arrConceptosContables" :value="concepto.codigo">{{ concepto.nombre }}</option>
            </select>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>