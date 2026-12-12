<?php headerAdmin($data); ?>
    <div class="d-flex align-items-end mb-3">
        <div class="form-control w-15">
            <label class="form-label">Mes:</label>
            <select v-model="objFiltros.periodo1">
                <option value="">Seleccione...</option>
                <option v-for="mes in arrMeses" :key="mes.number" :value="String(mes.number)">{{ textoOracion(mes.name) }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Año:</label>
            <select v-model="objFiltros.anio">
                <option value="">Seleccione...</option>
                <option v-for="anio in arrAnios" :key="anio" :value="anio">{{ anio }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Nivel:</label>
            <select v-model="objFiltros.nivel">
                <option v-for="nivel in arrNiveles" :key="nivel" :value="String(nivel)">{{ nivel }}</option>
            </select>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Centro de costo:</label>
            <select v-model="objFiltros.cc" :disabled="objFiltros.consolidado">
                <option value="">Todos</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ textoOracion(centro.name) }}</option>
            </select>
        </div>
        <div class="form-control" style="width: auto;">
            <label class="form-label">Consolidado:</label>
            <label for="checkConsolidado" class="form-switch">
                <input type="checkbox" id="checkConsolidado" v-model="objFiltros.consolidado">
                <span></span>
            </label>
        </div>
        <div class="form-control" style="width: auto;">
            <label class="form-label">Cierre:</label>
            <label for="checkCierre" class="form-switch">
                <input type="checkbox" id="checkCierre" v-model="objFiltros.cierre">
                <span></span>
            </label>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Libro mayor y balances<span v-if="strPeriodo">: {{ strPeriodo }}</span></h2>
    <div class="table-responsive overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Cuenta</th>
                    <th>Saldo anterior débito</th>
                    <th>Saldo anterior crédito</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Saldo final débito</th>
                    <th>Saldo final crédito</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="linea in arrLineas" :key="linea.code" :class="linea.report_level ? 'cursor-pointer' : 'fw-bold'" :title="linea.report_level ? 'Doble clic para ver el auxiliar de la cuenta' : ''" @dblclick="abrirAuxiliar(linea)">
                    <td>{{ linea.code }}</td>
                    <td>{{ textoOracion(linea.name) }}</td>
                    <td class="text-right">{{ linea.opening_debits_formato }}</td>
                    <td class="text-right">{{ linea.opening_credits_formato }}</td>
                    <td class="text-right">{{ linea.debits_formato }}</td>
                    <td class="text-right">{{ linea.credits_formato }}</td>
                    <td class="text-right">{{ linea.closing_debit_formato }}</td>
                    <td class="text-right">{{ linea.closing_credit_formato }}</td>
                </tr>
                <tr v-if="objTotales" class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Totales:</td>
                    <td class="text-right">{{ objTotales.opening_debits_formato }}</td>
                    <td class="text-right">{{ objTotales.opening_credits_formato }}</td>
                    <td class="text-right">{{ objTotales.debits_formato }}</td>
                    <td class="text-right">{{ objTotales.credits_formato }}</td>
                    <td class="text-right">{{ objTotales.closing_debit_formato }}</td>
                    <td class="text-right">{{ objTotales.closing_credit_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objGenerado && !isLoading && arrLineas.length == 0" class="text-center fw-normal">No hay cuentas con saldo o movimientos en el mes.</p>
    </div>
<?php footerAdmin($data); ?>
