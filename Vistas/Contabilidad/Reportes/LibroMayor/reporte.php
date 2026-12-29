<?php headerAdmin(['seccion' => true] + $data); ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea m-0" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="periodo1">Mes<span class="text-danger">*</span></label>
                <select id="periodo1" v-model="objFiltros.periodo1">
                    <option value="">Seleccione...</option>
                    <option v-for="mes in arrMeses" :key="mes.number" :value="String(mes.number)">{{ textoOracion(mes.name) }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="anio">Año<span class="text-danger">*</span></label>
                <select id="anio" v-model="objFiltros.anio">
                    <option value="">Seleccione...</option>
                    <option v-for="anio in arrAnios" :key="anio" :value="anio">{{ anio }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="nivel">Nivel</label>
                <select id="nivel" v-model="objFiltros.nivel">
                    <option v-for="nivel in arrNiveles" :key="nivel" :value="String(nivel)">{{ nivel }}</option>
                </select>
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="cc">Centro de costo</label>
                <select id="cc" v-model="objFiltros.cc" :disabled="objFiltros.consolidado">
                    <option value="">Todos</option>
                    <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ textoOracion(centro.name) }}</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="checkConsolidado">Consolidado</label>
                <div class="campo-lectura">
                    <label for="checkConsolidado" class="form-switch">
                        <input type="checkbox" id="checkConsolidado" v-model="objFiltros.consolidado">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="checkCierre">Cierre</label>
                <div class="campo-lectura">
                    <label for="checkCierre" class="form-switch">
                        <input type="checkbox" id="checkCierre" v-model="objFiltros.cierre">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrLineas.length }} {{ arrLineas.length === 1 ? 'cuenta' : 'cuentas' }} · {{ strPeriodo }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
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
                <tr v-if="!arrLineas.length">
                    <td colspan="8" class="text-center">{{ objGenerado ? 'No hay cuentas con saldo o movimientos en el mes.' : 'Genere el libro para ver las cuentas.' }}</td>
                </tr>
                <tr v-for="linea in arrLineas" :key="linea.code" :class="linea.report_level ? 'cursor-pointer' : 'fw-bold'" :title="linea.report_level ? 'Doble clic para ver el auxiliar de la cuenta' : ''" @dblclick="abrirAuxiliar(linea)">
                    <td>{{ linea.code }}</td>
                    <td>{{ textoOracion(linea.name) }}</td>
                    <td class="text-right text-nowrap">{{ linea.opening_debits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.opening_credits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.debits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.credits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.closing_debit_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.closing_credit_formato }}</td>
                </tr>
            </tbody>
            <tfoot v-if="objTotales" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.opening_debits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.opening_credits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.debits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.credits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.closing_debit_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.closing_credit_formato }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
