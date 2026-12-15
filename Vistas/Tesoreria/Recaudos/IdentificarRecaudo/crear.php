<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Número ingreso:</label>
            <input type="text" class="text-center" :value="intConsecutivo" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Número recaudo<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center colordobleclik" title="Doble clic para buscar el recaudo por clasificar" :value="objRecaudo ? objRecaudo.number : ''" @dblclick="abrirModal()" autocomplete="off" readonly>
        </div>
        <div class="form-control w-30">
            <label class="form-label">Centro de costo:</label>
            <input type="text" :value="objRecaudo ? objRecaudo.cost_center + (objRecaudo.cost_center_name ? ' - ' + objRecaudo.cost_center_name : '') : ''" readonly>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strConcepto">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Recaudado:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 text-center" :value="objRecaudo ? objRecaudo.bank_account_number : ''" readonly>
                <input type="text" :value="objRecaudo ? objRecaudo.bank_holder_name : ''" :title="objRecaudo ? objRecaudo.bank_name : ''" readonly>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 text-center" :value="objRecaudo ? objRecaudo.third_party : ''" readonly>
                <input type="text" :value="objRecaudo ? objRecaudo.third_party_name : ''" :title="objRecaudo ? objRecaudo.third_party_name : ''" readonly>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control">
            <label class="form-label">Concepto del recaudo:</label>
            <input type="text" :value="objRecaudo ? objRecaudo.concept : ''" :title="objRecaudo ? objRecaudo.concept : ''" readonly>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Detalle ingresos por identificar<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
    <div class="table-responsive" style="height: auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap" style="width: 1%;">Código</th>
                    <th>Ingreso</th>
                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrLineas" :key="index">
                    <td class="text-center">{{ linea.code }}</td>
                    <td>{{ linea.name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td colspan="3" class="text-center">Elija el recaudo por clasificar que se identifica.</td>
                </tr>
                <tr v-else class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Son:</label>
            <input type="text" :value="strLetras" readonly>
        </div>
    </div>
<?php footerAdmin($data); ?>
