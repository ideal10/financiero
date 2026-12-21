<?php headerAdmin($data); ?>
    <p v-if="strError" class="text-center fw-normal">{{ strError }}</p>
    <div v-if="objEgreso">
        <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <h2 class="titulos m-0">Egreso {{ objEgreso.number }}</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" :min="objEgreso.date.slice(0, 4) + '-01-01'" :max="objEgreso.date.slice(0, 4) + '-12-31'">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="estado(objEgreso.status).clase">{{ objEgreso.status_label }}</span>
                </div>
            </div>
        </div>
<?php require __DIR__.'/_encabezado.php'; ?>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" maxlength="300" v-model="strConcepto"></textarea>
            </div>
        </div>
        <p class="fw-normal">Solo se editan la fecha (dentro del mismo año) y el concepto; también cambian en el comprobante contable. Para cambiar la cuenta bancaria use Cambio de banco de egresos.</p>
    </div>
<?php footerAdmin($data); ?>
