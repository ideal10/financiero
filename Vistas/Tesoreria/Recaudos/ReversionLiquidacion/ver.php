<?php headerAdmin($data); ?>
<input type="hidden" ref="urlBase" value="<?= htmlspecialchars($data['url_base'], ENT_QUOTES, 'UTF-8') ?>">
    <div v-if="objReversion">
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Liquidación:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Reversión anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Reversión siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Fecha liquidación:</label>
                <input type="text" class="text-center" :value="fechaCorta(objReversion.date)" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Fecha reversión:</label>
                <input type="text" class="text-center" :value="fechaCorta(objReversion.reversal_date)" disabled>
            </div>
            <div class="form-control w-10">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge badge-warning">Reversada</span>
                </div>
            </div>
            <div class="form-control w-fill">
                <label class="form-label">Comprobante de reversión:</label>
                <input type="text" class="text-center" :value="'<?= (int) $data['tipo_comprobante'] ?> - ' + objReversion.number" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-fill">
                <label class="form-label">Tercero:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 me-1" :value="objReversion.third_party" title="Documento" disabled>
                    <input type="text" :value="objReversion.third_party_name" :title="objReversion.third_party_name" disabled>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objReversion.value)" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Concepto liquidación:</label>
                <textarea class="form-textarea" rows="2" :value="objReversion.concept" disabled></textarea>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Concepto reversión:</label>
                <textarea class="form-textarea" rows="2" :value="objReversion.reversal_concept" disabled></textarea>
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
                    <tr v-for="(linea, index) in objReversion.lines" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objReversion.lines.length">
                        <td colspan="3" class="text-center">La liquidación no tiene detalle.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h2 class="titulos m-0 mt-2">Discriminación contable de la reversión</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Cuenta</th>
                        <th>Nombre</th>
                        <th>Tercero</th>
                        <th class="text-nowrap" style="width: 1%;">C. costo</th>
                        <th>Detalle</th>
                        <th class="text-nowrap" style="width: 1%;">Débito</th>
                        <th class="text-nowrap" style="width: 1%;">Crédito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objReversion.accounting_entries" :key="index">
                        <td class="text-center">{{ linea.account }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-center">{{ linea.third_party }}</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td>{{ linea.detail }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.debit) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.credit) }}</td>
                    </tr>
                    <tr v-if="!objReversion.accounting_entries.length">
                        <td colspan="7" class="text-center">La reversión no tiene comprobante contable.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="5" class="text-right">Totales:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objReversion.debit_total) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objReversion.credit_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
