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
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Concepto contable entrada<span class="text-danger fw-bolder">*</span></label>
            <select v-model="txtSelectConceptoEntrada">
                <option value="">Seleccione concepto</option>
                <option v-for="item in arrConceptoEntrada" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Concepto contable devolutivo<span class="text-danger fw-bolder">*</span></label>
            <select v-model="txtSelectConceptoSalida">
                <option value="">Seleccione concepto</option>
                <option v-for="item in arrConceptoSalida" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>