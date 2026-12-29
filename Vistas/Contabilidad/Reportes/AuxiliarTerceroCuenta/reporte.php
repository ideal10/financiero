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
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarAlEscribir('cuentas')" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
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
    <div v-show="isModalTerceros" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terceros</h5>
                    <button type="button" @click="isModalTerceros = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Documento o nombre" v-model="strBuscarTercero" @input="buscarAlEscribir('terceros')" @keyup.enter="buscarTerceros()" @search="buscarTerceros()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" @dblclick="elegirTercero(tercero)">
                                    <td>{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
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
                <label class="form-label" for="tercero">Tercero</label>
                <input type="text" id="tercero" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar el tercero" v-model="objFiltros.tercero" @input="objFiltros.tercero = soloNumeros(objFiltros.tercero)" @change="buscarNombre('tercero')" @dblclick="abrirTerceros()">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="nombre_tercero">Nombre del tercero</label>
                <input type="text" id="nombre_tercero" :value="objNombres.tercero" :title="objNombres.tercero" readonly>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha inicial<span class="text-danger">*</span></label>
                <input type="date" id="fecha" v-model="objFiltros.fecha">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha2">Fecha final<span class="text-danger">*</span></label>
                <input type="date" id="fecha2" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="cc">Centro de costo</label>
                <select id="cc" v-model="objFiltros.cc">
                    <option value="">Todos</option>
                    <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                </select>
            </div>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta">Cuenta inicial<span class="text-danger">*</span></label>
                <input type="text" id="cuenta" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombre('cuenta')" @dblclick="abrirCuentas('cuenta')">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="nombre_cuenta">Nombre</label>
                <input type="text" id="nombre_cuenta" :value="objNombres.cuenta" :title="objNombres.cuenta" readonly>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta2">Cuenta final<span class="text-danger">*</span></label>
                <input type="text" id="cuenta2" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @change="buscarNombre('cuenta2')" @dblclick="abrirCuentas('cuenta2')">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="nombre_cuenta2">Nombre</label>
                <input type="text" id="nombre_cuenta2" :value="objNombres.cuenta2" :title="objNombres.cuenta2" readonly>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generarConValidacion()">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objReporte" class="resumen-busqueda">
        <span aria-live="polite">{{ objReporte.entries.length }} {{ objReporte.entries.length === 1 ? 'movimiento' : 'movimientos' }} · {{ objReporte.third_party }} {{ textoNombrePropio(objReporte.third_party_name) }} · {{ fechaDmy(objGenerado.fecha) }} a {{ fechaDmy(objGenerado.fecha2) }}</span>
    </div>
    <div class="table-responsive" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Fecha</th>
                    <th>Tipo comp.</th>
                    <th style="width: 1%">No. comp.</th>
                    <th style="width: 1%">CC</th>
                    <th>Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th>Tercero</th>
                    <th>Detalle</th>
                    <th>Saldo ant.</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Nuevo saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!objReporte?.entries.length">
                    <td colspan="12" class="text-center">{{ objGenerado ? 'No hay movimientos en el periodo.' : 'Genere el auxiliar para ver los movimientos.' }}</td>
                </tr>
                <tr v-for="(movimiento, index) in arrMovimientosVisibles" :key="index" class="fila-movimiento">
                    <td class="text-center text-nowrap">{{ movimiento.date }}</td>
                    <td>{{ textoOracion(movimiento.voucher_type_name) }}</td>
                    <td v-if="movimiento.voucher_category !== ''" class="text-center cursor-pointer text-primary" title="Doble clic para ver el comprobante" @dblclick="abrirComprobante(movimiento)">{{ movimiento.voucher_number }}</td>
                    <td v-else class="text-center">{{ movimiento.voucher_number }}</td>
                    <td class="text-center">{{ movimiento.cost_center }}</td>
                    <td>{{ movimiento.account }}</td>
                    <td>{{ textoOracion(movimiento.account_name) }}</td>
                    <td>{{ textoNombrePropio(movimiento.third_party_name) }}</td>
                    <td>{{ textoOracion(movimiento.detail) }}</td>
                    <td class="text-right text-nowrap">{{ movimiento.balance_before_formato }}</td>
                    <td class="text-right text-nowrap">{{ movimiento.debit_formato }}</td>
                    <td class="text-right text-nowrap">{{ movimiento.credit_formato }}</td>
                    <td class="text-right text-nowrap">{{ movimiento.balance_after_formato }}</td>
                </tr>
                <tr v-if="hayMasMovimientos" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="12" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrMovimientosVisibles.length }} de {{ objReporte.entries.length }} movimientos…</td>
                </tr>
            </tbody>
            <tfoot v-if="objReporte" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.opening_balance_formato }}</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.total_debits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.total_credits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.closing_balance_formato }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
