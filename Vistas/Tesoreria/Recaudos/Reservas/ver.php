<?php headerAdmin($data); ?>
<input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
<template v-if="objReserva">
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        <span v-else class="estado-documento" :class="'estado-documento--' + objReserva.status" role="status"
            :title="objReserva.status == 'S' ? '' : 'La reserva no se puede modificar.'">
            <span class="estado-documento__punto"></span>{{ objReserva.status_label }}<span v-if="objReserva.status != 'S'" class="estado-documento__nota">· solo consulta</span>
        </span>
    </div>
    <div v-show="!isCabeceraOculta">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label">Consecutivo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Reserva anterior">&lt;</button>
                    <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Reserva siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <input v-if="isEditable" type="date" class="text-center" v-model="strFecha">
                <input v-else type="text" class="text-center" :value="fechaCorta(objReserva.date)" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objReserva.fiscal_year" disabled>
            </div>
            <div class="form-control">
                <label class="form-label">Acuerdo:</label>
                <input type="text" :value="objReserva.agreement + ' - ' + objReserva.agreement_name" :title="objReserva.agreement_name" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="strConcepto" maxlength="200" :title="strConcepto" :disabled="!isEditable">
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(isEditable ? totalEdicion : objReserva.total)" disabled>
            </div>
        </div>
    </div>
<?php require __DIR__.'/_borde.php'; ?>
    <h2 class="titulos m-0 mt-2">Ingresos<span v-if="objReserva.lines.length">: {{ objReserva.lines.length }} {{ objReserva.lines.length == 1 ? 'línea' : 'líneas' }}</span></h2>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Rubro</th>
                    <th>Fuente</th>
                    <th class="text-nowrap" style="width: 1%;">Vigencia del gasto</th>
                    <th class="text-nowrap" style="width: 1%;">Medio de pago</th>
                    <th v-if="isEditable" class="text-nowrap" style="width: 1%;">Valor adicionado</th>
                    <th class="text-nowrap" :style="{ width: isEditable ? '15%' : '1%' }">{{ isEditable ? 'Valor reserva' : 'Valor ingresos' }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="linea in objReserva.lines" :key="linea.id">
                    <td class="text-nowrap">{{ linea.account }}</td>
                    <td class="text-nowrap">{{ linea.source }}</td>
                    <td class="text-center">{{ linea.expense_validity }}</td>
                    <td class="text-center">{{ linea.payment_method }}</td>
                    <template v-if="isEditable">
                        <td class="text-right text-nowrap">${{ $formatNumber(objTopes[linea.id] ?? linea.value) }}</td>
                        <td>
                            <div class="form-control p-0">
                                <input type="text" class="text-right" inputmode="decimal" autocomplete="off" :value="pesos(linea.typed)" @input="escribirPesos($event, linea)" :class="{ 'text-danger fw-bold': fueraDeRango(linea.typed, objTopes[linea.id] ?? linea.value) }" :title="'Entre $0.00 y $' + $formatNumber(objTopes[linea.id] ?? linea.value)">
                            </div>
                        </td>
                    </template>
                    <td v-else class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr v-if="!objReserva.lines.length">
                    <td :colspan="isEditable ? 6 : 5" class="text-center">La reserva no tiene ingresos.</td>
                </tr>
            </tbody>
            <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="4" class="text-right">Total:</td>
                    <td v-if="isEditable" class="text-right text-nowrap">${{ $formatNumber(totalTopes) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(isEditable ? totalEdicion : objReserva.lines_total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
<p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
