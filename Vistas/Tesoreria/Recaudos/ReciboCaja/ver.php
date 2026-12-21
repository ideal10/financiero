<?php headerAdmin($data); ?>
    <div v-show="strModal == 'nota'" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Notas para revelaciones</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <textarea rows="6" v-model="strNotaModal"></textarea>
                    </div>
                    <div class="d-flex justify-end">
                        <button type="button" class="btn btn-primary" @click="guardarNota()">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="objRecibo">
        <div class="d-flex flex-wrap">
            <div class="form-control w-25">
                <label class="form-label text-nowrap">No recibo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Anterior">&lt;</button>
                    <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="objRecibo.date" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objRecibo.fiscal_year" disabled>
            </div>
            <div class="form-control">
                <label class="form-label">Recaudo:</label>
                <input type="text" :value="tipos[objRecibo.type] ?? ''" disabled>
            </div>
            <div class="form-control" :class="objRecibo.type == '1' ? 'w-15' : 'w-30'">
                <label class="form-label text-nowrap">{{ objRecibo.is_agreement ? 'No. acuerdo' : 'No liquidación' }}:</label>
                <div class="cursor-pointer" title="Doble clic para ver la liquidación" @dblclick="verLiquidacion()">
                    <input type="text" class="text-center colordobleclik" style="pointer-events: none;" :value="objRecibo.settlement" disabled>
                </div>
            </div>
            <div v-if="objRecibo.type == '1'" class="form-control w-15">
                <label class="form-label">Tipo:</label>
                <input type="text" :value="objRecibo.is_agreement ? 'Por Acuerdo' : 'Por Liquidacion'" disabled>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="objRecibo.status == 'ACTIVO' ? 'badge-success' : 'badge-danger'">{{ objRecibo.status }}</span>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Recaudado en:</label>
                <input type="text" class="text-center" :value="objRecibo.mode == 'banco' ? 'Banco' : 'Caja'" disabled>
            </div>
            <div v-if="objRecibo.mode != 'banco' && objRecibo.cash_box_name" class="form-control w-35">
                <label class="form-label">Caja:</label>
                <input type="text" :value="objRecibo.cash_box_name" :title="objRecibo.cash_box_name" disabled>
            </div>
            <div v-if="objRecibo.mode == 'banco'" class="form-control w-70">
                <label class="form-label">Cuenta bancaria:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.bank_account_label" :title="'Cuenta contable ' + objRecibo.bank_account" disabled>
                    <input type="text" :value="objRecibo.bank_name" :title="objRecibo.bank_name" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control" :class="objRecibo.type == '1' || objRecibo.type == '2' ? 'w-50' : 'w-75'">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.third_party" title="Documento" disabled>
                    <input type="text" :value="objRecibo.third_party_name" :title="objRecibo.third_party_name" disabled>
                </div>
            </div>
            <div v-if="objRecibo.type == '1' || objRecibo.type == '2'" class="form-control w-25">
                <label class="form-label">No cuota:</label>
                <input type="text" class="text-center" :value="objRecibo.installment + ' / ' + objRecibo.installments" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right fw-bold" :value="objRecibo.value !== '' ? '$' + $formatNumber(objRecibo.value) : ''" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <div class="d-flex">
                    <input type="text" :value="objRecibo.concept" :title="objRecibo.concept" disabled>
                    <button type="button" class="btn ms-1 text-nowrap" :class="objRecibo.note ? 'btn-success' : 'btn-primary'" :title="objRecibo.note ? 'Editar la nota para revelaciones' : 'Agregar una nota para revelaciones'" @click="abrirNotaRecibo()">Notas</button>
                </div>
            </div>
        </div>
        <div class="nav-tabs p-1 mt-2">
            <div class="nav-item" :class="{ active: strTab == 'recibo' }" @click="strTab = 'recibo'">Recibo caja ({{ objRecibo.lines.length }})</div>
            <div class="nav-item" :class="{ active: strTab == 'presupuesto' }" @click="strTab = 'presupuesto'">Afectación presupuestal ({{ objRecibo.budget.length }})</div>
        </div>
        <div v-show="strTab == 'recibo'">
            <div class="table-responsive" style="height: auto">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="text-nowrap" style="width: 10%;">Código</th>
                            <th>Ingreso</th>
                            <th class="text-nowrap" style="width: 20%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in objRecibo.lines" :key="index" class="cursor-pointer" title="Doble clic para ver el ingreso" @dblclick="verIngreso(linea.code)">
                            <td class="text-center">{{ linea.code }}</td>
                            <td>{{ linea.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        </tr>
                        <tr v-if="!objRecibo.lines.length">
                            <td colspan="3" class="text-center">Sin registros.</td>
                        </tr>
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecibo.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Son:</label>
                    <input type="text" :value="strLetras" :title="strLetras" disabled>
                </div>
            </div>
        </div>
        <div v-show="strTab == 'presupuesto'" class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 10%;">Cuenta</th>
                        <th>Nombre cuenta</th>
                        <th style="width: 30%;">Fuente</th>
                        <th style="width: 15%;">Sección presupuestal</th>
                        <th class="text-nowrap" style="width: 15%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objRecibo.budget" :key="index">
                        <td>{{ linea.account }}</td>
                        <td>{{ linea.name }}</td>
                        <td>{{ linea.source }} - {{ linea.source_name }}</td>
                        <td>{{ linea.section }} - {{ linea.section_name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objRecibo.budget.length">
                        <td colspan="5" class="text-center">Sin afectación presupuestal.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objRecibo.budget_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
