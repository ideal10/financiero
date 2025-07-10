<?php headerAdmin($data);?>
<div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombre">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Sigla<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtSigla">
        </div>
    </div>
</div>
<?php footerAdmin($data);?>