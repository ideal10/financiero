<?php headerAdmin($data); ?>
    <div v-if="objSuperavit">
        <h2 class="titulos m-0">Superávit</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Consecutivo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Superávit anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Superávit siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="fechaCorta(objSuperavit.date)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objSuperavit.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center gap-2" style="height: 1.8rem;">
                    <span class="badge" :class="objSuperavit.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objSuperavit.status_label }}</span>
<?php if ($data['puede_editar']) { ?>
                    <button v-if="objSuperavit.status == 'S'" type="button" class="btn btn-sm btn-primary" @click="editar(objSuperavit.number)">Editar</button>
<?php } ?>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objSuperavit.total)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Acuerdo:</label>
                <input type="text" :value="objSuperavit.agreement + ' - ' + objSuperavit.agreement_name" :title="objSuperavit.agreement_name" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <textarea class="form-textarea" rows="2" :value="objSuperavit.concept" readonly></textarea>
            </div>
        </div>
<?php $editable = false; require __DIR__.'/_lineas.php'; ?>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
