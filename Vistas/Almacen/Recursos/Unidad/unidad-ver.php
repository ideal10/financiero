<?php headerAdmin($data);?>
<div>
    <div class="d-flex w-75">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" class="text-center" v-model="intConsecutivo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>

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