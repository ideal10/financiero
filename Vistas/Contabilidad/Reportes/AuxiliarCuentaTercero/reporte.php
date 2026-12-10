<?php headerAdmin($data); ?>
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
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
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
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha2">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Centro de costo:</label>
            <select v-model="objFiltros.cc">
                <option value="">Todos</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Tercero:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="objFiltros.tercero" inputmode="numeric" @input="objFiltros.tercero = soloNumeros(objFiltros.tercero)" @change="buscarNombres('tercero')" @dblclick="abrirTerceros()">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre del tercero:</label>
            <input type="text" :value="objNombres.tercero" readonly>
        </div>
    </div>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Cuenta inicial:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" inputmode="numeric" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombres('cuenta')" @dblclick="abrirCuentas('cuenta')">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta final:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" inputmode="numeric" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @change="buscarNombres('cuenta2')" @dblclick="abrirCuentas('cuenta2')">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta2" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Consolidado:</label>
            <div class="d-flex align-items-center justify-between gap-2">
                <label for="checkConsolidado" class="form-switch">
                    <input type="checkbox" id="checkConsolidado" v-model="objFiltros.consolidado">
                    <span></span>
                </label>
                <button type="button" @click="generar()" class="btn btn-primary">Generar</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">
        Auxiliar por cuenta y tercero<span v-if="objGenerado">: {{ objGenerado.cuenta }} {{ objGenerado.nombre_cuenta }} a {{ objGenerado.cuenta2 }} {{ objGenerado.nombre_cuenta2 }}</span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th>Nit/Cédula</th>
                    <th>Tercero</th>
                    <th>Saldo ant.</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Nuevo saldo</th>
                </tr>
            </thead>
            <tbody v-if="objGenerado">
                <template v-for="(fila, index) in arrFilasVisibles" :key="index">
                    <tr v-if="fila.esCuenta" class="fw-bold bg-gray fila-movimiento">
                        <td>{{ fila.account }}</td>
                        <td colspan="7">{{ textoOracion(fila.account_name) }}</td>
                    </tr>
                    <tr v-else class="cursor-pointer fila-movimiento" title="Doble clic para ver el auxiliar de la cuenta y el tercero" @dblclick="abrirAuxiliarTercero(fila)">
                        <td>{{ fila.account }}</td>
                        <td>{{ textoOracion(fila.account_name) }}</td>
                        <td>{{ fila.third_party }}</td>
                        <td>{{ textoNombrePropio(fila.third_party_name) }}</td>
                        <td class="text-right">{{ fila.opening_balance_formato }}</td>
                        <td class="text-right">{{ fila.debits_formato }}</td>
                        <td class="text-right">{{ fila.credits_formato }}</td>
                        <td class="text-right">{{ fila.closing_balance_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="8" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="4" class="text-right">Totales:</td>
                    <td class="text-right">${{ objTotales.opening_balance_formato }}</td>
                    <td class="text-right">${{ objTotales.debits_formato }}</td>
                    <td class="text-right">${{ objTotales.credits_formato }}</td>
                    <td class="text-right">${{ objTotales.closing_balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objGenerado && arrLineas.length == 0" class="text-center fw-normal">No hay movimientos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
