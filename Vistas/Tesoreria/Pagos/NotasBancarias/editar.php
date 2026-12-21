<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="intEditar">
    <div v-if="objNota">
        <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <h2 class="titulos m-0">Nota bancaria {{ objNota.number }}</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" @change="getGastos()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Tipo de movimiento:</label>
                <input type="text" class="text-center" :value="objNota.movement_type" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(total)" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strConcepto" maxlength="200"></textarea>
            </div>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
