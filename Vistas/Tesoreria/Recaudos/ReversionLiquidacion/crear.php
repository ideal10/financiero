<?php headerAdmin($data); ?>
<input type="hidden" ref="urlBase" value="<?= htmlspecialchars($data['url_base'], ENT_QUOTES, 'UTF-8') ?>">
<?php require __DIR__.'/_modal.php'; ?>
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Reversión</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha reversión<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" class="text-center" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Liquidación<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center colordobleclik" title="Doble clic para buscar la liquidación" :value="objLiquidacion ? objLiquidacion.number : ''" @dblclick="abrirModal()" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha liquidación:</label>
            <input type="text" class="text-center" :value="objLiquidacion ? fechaCorta(objLiquidacion.date) : ''" disabled>
        </div>
        <div class="form-control w-40">
            <label class="form-label">Tercero:</label>
            <input type="text" :value="objLiquidacion ? objLiquidacion.third_party + ' - ' + objLiquidacion.third_party_name : ''" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Valor:</label>
            <input type="text" class="text-right" :value="objLiquidacion ? '$' + $formatNumber(objLiquidacion.value) : ''" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto liquidación:</label>
            <textarea class="form-textarea" rows="2" :value="objLiquidacion ? objLiquidacion.concept : ''" disabled></textarea>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto reversión<span class="text-danger fw-bolder">*</span>:</label>
            <textarea class="form-textarea" rows="2" v-model="strConcepto"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle de la liquidación <?= htmlspecialchars($data['liquidacion'], ENT_QUOTES, 'UTF-8') ?></h2>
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
                    <td colspan="3" class="text-center">{{ objLiquidacion ? 'La liquidación no tiene detalle.' : 'Doble clic en Liquidación para elegir la que se reversa.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
