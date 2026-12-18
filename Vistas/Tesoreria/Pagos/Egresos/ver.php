<?php headerAdmin($data); ?>
    <input type="hidden" ref="isEditable" value="<?= $data['puede_editar'] ? '1' : '0' ?>">
    <p v-if="strError" class="text-center fw-normal">{{ strError }}</p>
    <div v-if="objEgreso">
        <h2 class="titulos m-0">Egreso</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Egreso:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Egreso anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Egreso siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="fechaCorta(objEgreso.date)" readonly>
            </div>
            <div class="form-control w-10">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objEgreso.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="estado(objEgreso.status).clase">{{ objEgreso.status_label }}</span>
                </div>
            </div>
            <div class="form-control justify-end" style="width: auto;" v-if="isCambiable">
                <div class="d-flex">
                    <button type="button" class="btn btn-primary me-1" @click="editar()">Editar</button>
                    <button type="button" class="btn btn-danger" @click="abrirReversion()">Reversar</button>
                </div>
            </div>
        </div>
<?php require __DIR__.'/_encabezado.php'; ?>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <textarea class="form-textarea" rows="2" :value="objEgreso.concept" readonly></textarea>
            </div>
        </div>
        <div v-if="objEgreso.reversal" class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Reversado el:</label>
                <input type="text" class="text-center" :value="fechaCorta(objEgreso.reversal.date)" readonly>
            </div>
            <div class="form-control w-85">
                <label class="form-label">Motivo de la reversión:</label>
                <input type="text" :value="objEgreso.reversal.concept" readonly>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle de la orden de pago</h2>
        <div class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center"><th>Rubro</th><th>Fuente</th><th>Valor</th></tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objEgreso.lines" :key="index">
                        <td>{{ linea.account }} - {{ linea.name }}</td>
                        <td>{{ linea.source }} - {{ linea.source_name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objEgreso.lines_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap">
            <div class="w-50 pe-1">
                <h2 class="titulos m-0 mt-2">Retenciones</h2>
                <table class="table table-hover fw-normal">
                    <thead><tr class="text-center"><th>Retención</th><th>%</th><th>Valor</th></tr></thead>
                    <tbody>
                        <tr v-for="(retencion, index) in objEgreso.withholdings" :key="index">
                            <td>{{ retencion.code }} - {{ retencion.name }}</td>
                            <td class="text-center">{{ retencion.percentage }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(Math.round(retencion.value)) }}</td>
                        </tr>
                        <tr v-if="objEgreso.withholdings.length == 0"><td colspan="3" class="text-center">Sin retenciones.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="w-50 ps-1">
                <h2 class="titulos m-0 mt-2">Afectación presupuestal de retenciones</h2>
                <table class="table table-hover fw-normal">
                    <thead><tr class="text-center"><th>Cuenta</th><th>Valor</th></tr></thead>
                    <tbody>
                        <tr v-for="(retencion, index) in objEgreso.budget_withholdings" :key="index">
                            <td>{{ retencion.account }} - {{ retencion.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                        </tr>
                        <tr v-if="objEgreso.budget_withholdings.length == 0"><td colspan="2" class="text-center">Sin afectación.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Comprobante contable</h2>
        <div class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead><tr class="text-center"><th>Cuenta</th><th>Detalle</th><th>Débito</th><th>Crédito</th></tr></thead>
                <tbody>
                    <tr v-for="(asiento, index) in objEgreso.entries" :key="index">
                        <td>{{ asiento.account }} - {{ asiento.name }}</td>
                        <td>{{ asiento.detail }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(asiento.debit) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(asiento.credit) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-right">Totales:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objEgreso.debit_total) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objEgreso.credit_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div v-show="isReversion" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reversar egreso {{ objEgreso?.number }}</h5>
                    <button type="button" @click="isReversion = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap">
                        <div class="form-control w-25">
                            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                            <input type="date" v-model="strFechaReversion">
                        </div>
                        <div class="form-control w-75">
                            <label class="form-label">Descripción<span class="text-danger fw-bolder">*</span>:</label>
                            <input type="text" v-model="strDescripcion" maxlength="300">
                        </div>
                    </div>
                    <div class="d-flex justify-end">
                        <button type="button" class="btn btn-danger" @click="reversar()">Reversar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
