<?php headerAdmin($data); ?>
<input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="intConsecutivo">
<template v-if="objRecaudo">
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <span class="estado-documento" :class="'estado-documento--' + objRecaudo.status" role="status"
            :title="objRecaudo.status == 'S' ? '' : 'El recaudo no se puede modificar.'">
            <span class="estado-documento__punto"></span>{{ objRecaudo.status_label }}<span v-if="objRecaudo.status != 'S'" class="estado-documento__nota">· solo consulta</span>
        </span>
    </div>
    <div v-show="!isCabeceraOculta">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label">No. recaudo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Recaudo anterior">&lt;</button>
                    <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Recaudo siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="fechaCorta(objRecaudo.date)" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objRecaudo.fiscal_year" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Destino:</label>
                <input type="text" class="text-center" :value="objRecaudo.destination_label" disabled>
            </div>
            <div class="form-control w-40">
                <label class="form-label">Centro de costo:</label>
                <input type="text" :value="objRecaudo.cost_center + ' - ' + objRecaudo.cost_center_name" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Recaudado en:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecaudo.bank.number" disabled>
                    <input type="text" :value="objRecaudo.bank.holder_name + (objRecaudo.bank.account ? ' - ' + objRecaudo.bank.account : '')" disabled>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecaudo.third_party" disabled>
                    <input type="text" :value="objRecaudo.third_party_name" :title="objRecaudo.third_party_name" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto recaudo:</label>
                <input type="text" :value="objRecaudo.concept" :title="objRecaudo.concept" disabled>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
        <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-label="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-expanded="String(!isCabeceraOculta)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: strTab == 'ingresos' }" @click="strTab = 'ingresos'">Recaudo transferencia</div>
        <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retención ingresos propios</div>
        <div class="nav-item" :class="{ active: strTab == 'presupuesto' }" @click="strTab = 'presupuesto'">Afectación presupuestal</div>
    </div>
    <div class="nav-tabs-content">
        <div class="nav-content" :class="{ active: strTab == 'ingresos' }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="text-nowrap" style="width: 1%;">Código</th>
                            <th>Fuente de recurso</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in objRecaudo.lines" :key="index">
                            <td class="text-center">{{ linea.code }}</td>
                            <td>{{ linea.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        </tr>
                        <tr v-if="!objRecaudo.lines.length">
                            <td colspan="3" class="text-center">El recaudo no tiene ingresos.</td>
                        </tr>
                    </tbody>
                    <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.total) }}</td>
                        </tr>
                        <tr class="bg-gray">
                            <td class="text-right fw-bold">Son:</td>
                            <td colspan="2">{{ strLetras }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="nav-content" :class="{ active: strTab == 'retenciones' }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="text-nowrap" style="width: 1%;">Retención</th>
                            <th>Nombre retención</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(retencion, index) in objRecaudo.discounts" :key="index">
                            <td class="text-center">{{ retencion.code }}</td>
                            <td>{{ retencion.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                        </tr>
                        <tr v-if="!objRecaudo.discounts.length">
                            <td colspan="3" class="text-center">El recaudo no tiene retenciones.</td>
                        </tr>
                    </tbody>
                    <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.discounts_total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="nav-content" :class="{ active: strTab == 'presupuesto' }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="text-nowrap" style="width: 1%;">Cuenta</th>
                            <th>Nombre cuenta</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(fila, index) in objRecaudo.budget" :key="index">
                            <td class="text-nowrap">{{ fila.account }}</td>
                            <td>{{ fila.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                        </tr>
                        <tr v-if="!objRecaudo.budget.length">
                            <td colspan="3" class="text-center">El recaudo no tiene afectación presupuestal en la vigencia del usuario.</td>
                        </tr>
                    </tbody>
                    <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.budget_total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</template>
<p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
