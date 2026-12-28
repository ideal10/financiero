<?php headerAdmin(['seccion' => true] + $data); ?>
    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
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
            <div class="form-control campo-md">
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
            <div class="form-control campo-lg">
                <span class="form-label">Centros de costo</span>
                <selector-multiple v-model="arrCentrosElegidos" :opciones="arrOpcionesCentros" vacio="Todos"></selector-multiple>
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
        <span aria-live="polite">{{ intCuentas }} {{ intCuentas === 1 ? 'cuenta' : 'cuentas' }} · {{ fechaDmy(objGenerado.fecha) }} a {{ fechaDmy(objGenerado.fecha2) }}</span>
    </div>
    <div class="table-responsive" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Cuenta</th>
                    <th>Saldo anterior</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Saldo final</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!intCuentas">
                    <td colspan="6" class="text-center">{{ objGenerado ? 'No hay cuentas con saldo o movimientos en el periodo.' : 'Genere el balance para ver las cuentas y sus terceros.' }}</td>
                </tr>
                <template v-for="(fila, index) in arrFilasVisibles" :key="index">
                    <tr v-if="fila.esTercero" class="bg-green-cyan fila-balance">
                        <td>{{ fila.code }}</td>
                        <td>{{ textoNombrePropio(fila.name) }}</td>
                        <td class="text-right text-nowrap">0.00</td>
                        <td class="text-right text-nowrap">{{ fila.debits_formato }}</td>
                        <td class="text-right text-nowrap">{{ fila.credits_formato }}</td>
                        <td class="text-right text-nowrap">0.00</td>
                    </tr>
                    <tr v-else class="fila-balance" :class="{ 'fw-bold': !fila.detail, 'cursor-pointer': fila.auxiliary }" @dblclick="abrirAuxiliar(fila)">
                        <td>{{ fila.code }}</td>
                        <td>{{ textoOracion(fila.name) }}</td>
                        <td class="text-right text-nowrap">{{ fila.opening_balance_formato }}</td>
                        <td class="text-right text-nowrap">{{ fila.debits_formato }}</td>
                        <td class="text-right text-nowrap">{{ fila.credits_formato }}</td>
                        <td class="text-right text-nowrap">{{ fila.closing_balance_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="6" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
            </tbody>
            <tfoot v-if="objTotales" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.opening_balance_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.debits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.credits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">{{ objTotales.closing_balance_formato }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
