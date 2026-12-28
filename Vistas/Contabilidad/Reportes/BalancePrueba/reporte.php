<?php
/**
 * Contabilidad > Reportes > Balance de prueba. Datos y métodos:
 * assets/js/Contabilidad/Reportes/balance_prueba.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar cuenta" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" :class="{ 'fw-bold bg-gray': cuenta.type !== 'Auxiliar' }" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea m-0" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-xs">
                <label class="form-label" for="nivel">Nivel</label>
                <select id="nivel" v-model="objFiltros.nivel">
                    <option v-for="nivel in arrNiveles" :key="nivel" :value="String(nivel)">{{ nivel }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha inicial</label>
                <input type="date" id="fecha" v-model="objFiltros.fecha">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha2">Fecha final</label>
                <input type="date" id="fecha2" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta1">Cuenta inicial</label>
                <input type="text" id="cuenta1" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta1" @input="objFiltros.cuenta1 = soloNumeros(objFiltros.cuenta1)" @dblclick="abrirCuentas('cuenta1')">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta2">Cuenta final</label>
                <input type="text" id="cuenta2" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @dblclick="abrirCuentas('cuenta2')">
            </div>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <span class="form-label">Origen de los datos</span>
                <div class="segmentado" role="group" aria-label="Origen de los datos">
                    <button v-for="(nombre, origen) in { entidad: 'Entidad', agregado: 'Agregado', externo: 'Externo' }" :key="origen" type="button" :class="{ 'segmentado--activo': objFiltros.origen === origen }" :aria-pressed="String(objFiltros.origen === origen)" @click="elegirOrigen(origen)">{{ nombre }}</button>
                </div>
            </div>
            <multiselect v-if="objFiltros.origen === 'entidad'" class="campo-xl" tag="centros" title="Centros de costo" placeholder="Todos" all="true" search="true" :values="['code']" :showup="['code']" :options="arrCentros" v-model="arrCentrosElegidos">
                <template v-slot="{options}">
                    <multiselect-option v-for="centro in options" :key="centro.code" :checked="centro.is_checked" :tag="'centros' + centro.code" :data="centro">{{ centro.code }} - {{ centro.name }}</multiselect-option>
                </template>
            </multiselect>
            <div v-if="objFiltros.origen === 'externo'" class="form-control campo-xl">
                <label class="form-label" for="externo">Entidad externa<span class="text-danger">*</span></label>
                <select id="externo" v-model="objFiltros.externo">
                    <option value="">Seleccione...</option>
                    <option v-for="externo in arrExternos" :key="externo.code" :value="externo.code">{{ externo.code }} - {{ externo.name }}</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="checkCierre" title="Incluye los comprobantes de cierre">Cierre</label>
                <div class="campo-lectura">
                    <label for="checkCierre" class="form-switch">
                        <input type="checkbox" id="checkCierre" v-model="objFiltros.cierre">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="checkSinReversion" title="Quita los documentos reversados en el periodo y sus reversiones">Sin reversión</label>
                <div class="campo-lectura">
                    <label for="checkSinReversion" class="form-switch">
                        <input type="checkbox" id="checkSinReversion" v-model="objFiltros.sin_reversion">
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
        <span aria-live="polite">{{ arrLineas.length }} {{ arrLineas.length === 1 ? 'cuenta' : 'cuentas' }} · {{ fechaDmy(objGenerado.fecha) }} a {{ fechaDmy(objGenerado.fecha2) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Cuenta</th>
                    <th style="width: 13%">Saldo anterior</th>
                    <th style="width: 13%">Débito</th>
                    <th style="width: 13%">Crédito</th>
                    <th style="width: 13%">Saldo final</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!arrLineas.length">
                    <td colspan="6" class="text-center">{{ objGenerado ? 'No hay cuentas con saldo o movimientos en el periodo.' : 'Genere el balance para ver las cuentas.' }}</td>
                </tr>
                <tr v-for="linea in arrLineas" :key="linea.code" :class="{ 'fw-bold': !linea.detail, 'cursor-pointer': linea.auxiliary }" :title="linea.auxiliary ? 'Doble clic para abrir el auxiliar de la cuenta' : null" @dblclick="abrirAuxiliar(linea)">
                    <td>{{ linea.code }}</td>
                    <td>{{ textoOracion(linea.name) }}</td>
                    <td class="text-right text-nowrap">{{ linea.opening_balance_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.debits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.credits_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.closing_balance_formato }}</td>
                </tr>
            </tbody>
            <tfoot v-if="objTotales && arrLineas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Totales:</td>
                    <td class="text-right text-nowrap">{{ objTotales.opening_balance_formato }}</td>
                    <td class="text-right text-nowrap">{{ objTotales.debits_formato }}</td>
                    <td class="text-right text-nowrap">{{ objTotales.credits_formato }}</td>
                    <td class="text-right text-nowrap">{{ objTotales.closing_balance_formato }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
