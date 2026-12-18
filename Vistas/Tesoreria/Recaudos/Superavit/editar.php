<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="intEditar">
    <div v-if="objSuperavit">
        <h2 class="titulos m-0">Superávit {{ objSuperavit.number }}</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objSuperavit.fiscal_year" disabled>
            </div>
            <div class="form-control w-55">
                <label class="form-label">Acuerdo:</label>
                <input type="text" :value="objSuperavit.agreement + ' - ' + objSuperavit.agreement_name" :title="objSuperavit.agreement_name" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(totalEdicion)" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strConcepto" maxlength="200"></textarea>
            </div>
        </div>
<?php $editable = true; require __DIR__.'/_lineas.php'; ?>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
