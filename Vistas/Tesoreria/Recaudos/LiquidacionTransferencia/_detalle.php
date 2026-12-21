<?php
/**
 * The detail of Crear and Ver: the form that adds a line (only while the
 * settlement can be edited) and the table of lines with their total.
 */
?>
<h2 class="titulos m-0">Detalle</h2>
<div v-if="isEditable" class="d-flex w-100">
    <div class="form-control">
        <label class="form-label">Código de ingreso:</label>
        <div class="d-flex">
            <input type="text" class="w-25 me-1 colordobleclik" title="Doble clic para buscar el ingreso" :value="objIngreso.code" @dblclick="abrirModal('ingresos')" autocomplete="off" readonly>
            <input type="text" :value="objIngreso.name" :title="objIngreso.name" disabled>
        </div>
    </div>
    <div class="form-control" v-show="objIngreso.type == 'S' && objIngreso.sources.length > 0">
        <label class="form-label">Fuente:</label>
        <div class="d-flex">
            <input type="text" class="w-25 me-1 colordobleclik" title="Doble clic para elegir la fuente" :value="objFuente.code" @dblclick="abrirModal('fuentes')" autocomplete="off" readonly>
            <input type="text" :value="objFuente.name" :title="objFuente.name" disabled>
        </div>
    </div>
    <div class="form-control w-50">
        <label class="form-label">Sección presupuestal:</label>
        <select v-model="strSeccion">
            <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }}-{{ seccion.name }}</option>
        </select>
    </div>
    <div class="form-control w-50">
        <label class="form-label">Valor:</label>
        <div class="form-number number-primary">
            <span></span>
            <input class="text-right me-1" type="text" inputmode="decimal" v-model="strValor" @input="darFormatoValor()">
            <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
        </div>
    </div>
</div>
<div class="table-responsive">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Ingreso</th>
                <th>Sección presupuestal</th>
                <th>Fuente</th>
                <th class="text-nowrap" style="width: 1%;">Valor</th>
                <th v-if="isEditable" class="text-nowrap" style="width: 1%;">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(linea, index) in arrDetalle" :key="index">
                <td>{{ linea.ingreso.codigo }}-{{ linea.ingreso.nombre }}</td>
                <td>{{ linea.seccion.codigo }}-{{ linea.seccion.nombre }}</td>
                <td>{{ linea.fuente.codigo }}-{{ linea.fuente.nombre }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(linea.valor) }}</td>
                <td v-if="isEditable" class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="eliminar(index)">Eliminar</button></td>
            </tr>
            <tr v-if="arrDetalle.length == 0 && isEditable">
                <td :colspan="isEditable ? 5 : 4" class="text-center">Agregue los ingresos de la liquidación.</td>
            </tr>
        </tbody>
        <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td colspan="3" class="text-right">Total:</td>
                <td class="text-right text-nowrap">${{ $formatNumber(totalValor) }}</td>
                <td v-if="isEditable"></td>
            </tr>
        </tfoot>
    </table>
</div>
