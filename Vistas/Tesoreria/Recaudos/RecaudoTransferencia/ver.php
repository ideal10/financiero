<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modal.php'; ?>
<input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="intConsecutivo">
<input type="hidden" value="<?= htmlspecialchars((string) $data['modo'], ENT_QUOTES, 'UTF-8') ?>" ref="modo">
<input type="hidden" value="<?= !empty($data['editable']) ? '1' : '' ?>" ref="editable">
<template v-if="objRecaudo">
    <div class="d-flex align-items-center barra-estado">
        <p v-if="isEditable" class="m-0 ms-2" style="flex: 1 1 auto;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
        <p v-else class="m-0 ms-2" style="flex: 1 1 auto;"></p>
        <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        <span v-else class="estado-documento" :class="'estado-documento--' + objRecaudo.status" role="status"
            :title="objRecaudo.status == 'S' ? '' : 'El recaudo no se puede modificar.'">
            <span class="estado-documento__punto"></span>{{ objRecaudo.status_label }}<span v-if="objRecaudo.status != 'S'" class="estado-documento__nota">· solo consulta</span>
        </span>
    </div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Recaudo anterior">&lt;</button>
                <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Recaudo siguiente">&gt;</button>
            </div>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <input v-if="isEditable" type="date" class="text-center" v-model="strFecha">
            <input v-else type="text" class="text-center" :value="fechaCorta(objRecaudo.date)" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">No. liquidación:</label>
            <div class="cursor-pointer" title="Doble clic para ver la liquidación" @dblclick="verLiquidacion()">
                <input type="text" class="text-center colordobleclik" style="pointer-events: none;" :value="objRecaudo.settlement.number" disabled>
            </div>
        </div>
        <div class="form-control w-10">
            <label class="form-label">Estado:</label>
            <div class="d-flex align-items-center" style="height: 1.8rem;">
                <span class="badge" :class="objRecaudo.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objRecaudo.status_label }}</span>
            </div>
        </div>
        <div class="form-control w-fill">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25 me-1" :value="objRecaudo.settlement.third_party" disabled>
                <input type="text" :value="objRecaudo.settlement.third_party_name" :title="objRecaudo.settlement.third_party_name" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Recaudado en:</label>
            <input type="text" :value="objRecaudo.settlement.with_funds ? 'Banco' : 'Medio de pago'" disabled>
        </div>
        <div class="form-control w-fill">
            <label class="form-label">Cuenta<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input v-if="isEditable" type="text" class="w-25 me-1 colordobleclik" title="Doble clic para buscar la cuenta" :value="objCuenta ? objCuenta.number : ''" @dblclick="abrirCuentas()" autocomplete="off" readonly>
                <input v-else type="text" class="w-25 me-1" :value="objCuenta ? objCuenta.number : ''" disabled>
                <input type="text" :value="objCuenta ? objCuenta.name : ''" :title="objCuenta ? objCuenta.name : ''" disabled>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Total:</label>
            <input type="text" class="text-right" :value="$formatNumber(objRecaudo.total)" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Concepto:</label>
        <textarea rows="3" :value="objRecaudo.settlement.concept" disabled></textarea>
    </div>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: strTab == 'detalle' }" @click="strTab = 'detalle'">Detalle</div>
        <div v-if="objRecaudo.budget.length > 0" class="nav-item" :class="{ active: strTab == 'presupuesto' }" @click="strTab = 'presupuesto'">Afectación presupuestal</div>
    </div>
    <div class="nav-tabs-content">
        <div class="nav-content" :class="{ active: strTab == 'detalle' }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Ingreso</th>
                            <th>Sección presupuestal</th>
                            <th>Fuente</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in objRecaudo.settlement.lines" :key="index">
                            <td>{{ linea.income }}-{{ linea.income_name }}</td>
                            <td>{{ linea.section }}-{{ linea.section_name }}</td>
                            <td>{{ linea.source }}-{{ linea.source_name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="3" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div v-if="objRecaudo.budget.length > 0" class="nav-content" :class="{ active: strTab == 'presupuesto' }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Cuenta</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(fila, index) in objRecaudo.budget" :key="index">
                            <td>{{ fila.account }}-{{ fila.name }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.total) }}</td>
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
