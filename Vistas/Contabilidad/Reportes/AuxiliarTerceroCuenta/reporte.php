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
        <div class="form-control w-15">
            <label class="form-label">Tercero:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="objFiltros.tercero" inputmode="numeric" @input="objFiltros.tercero = soloNumeros(objFiltros.tercero)" @change="buscarNombre('tercero')" @dblclick="abrirTerceros()">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre del tercero:</label>
            <input type="text" :value="objNombres.tercero" readonly>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Centro de costo:</label>
            <select v-model="objFiltros.cc">
                <option value="">Todos</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Cuenta inicial:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" inputmode="numeric" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombre('cuenta')" @dblclick="abrirCuentas('cuenta')">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta final:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" inputmode="numeric" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @change="buscarNombre('cuenta2')" @dblclick="abrirCuentas('cuenta2')">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta2" readonly>
        </div>
        <div class="form-control w-15 justify-end">
            <button type="button" @click="generarConValidacion()" class="btn btn-primary">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">
        Auxiliar por tercero y cuenta<span v-if="objReporte">: {{ objReporte.third_party }} {{ objReporte.third_party_name }}</span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Fecha</th>
                    <th>Tipo comp.</th>
                    <th>No. comp.</th>
                    <th>CC</th>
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
            <tbody v-if="objReporte">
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
                    <td class="text-right">{{ movimiento.balance_before_formato }}</td>
                    <td class="text-right">{{ movimiento.debit_formato }}</td>
                    <td class="text-right">{{ movimiento.credit_formato }}</td>
                    <td class="text-right">{{ movimiento.balance_after_formato }}</td>
                </tr>
                <tr v-if="hayMasMovimientos" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="12" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrMovimientosVisibles.length }} de {{ objReporte.entries.length }} movimientos…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="text-right">Totales:</td>
                    <td class="text-right">${{ objReporte.opening_balance_formato }}</td>
                    <td class="text-right">${{ objReporte.total_debits_formato }}</td>
                    <td class="text-right">${{ objReporte.total_credits_formato }}</td>
                    <td class="text-right">${{ objReporte.closing_balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay movimientos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
