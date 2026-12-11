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
                                <template v-for="cuenta in arrCuentas" :key="cuenta.code">
                                    <tr v-if="cuenta.type === 'Auxiliar'" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                        <td>{{ cuenta.code }}</td>
                                        <td>{{ cuenta.name }}</td>
                                    </tr>
                                    <tr v-else class="fw-bold bg-gray" title="Cuenta mayor: elija una de sus auxiliares">
                                        <td>{{ cuenta.code }}</td>
                                        <td>{{ cuenta.name }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap mb-2">
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha2">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" inputmode="numeric" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombreCuenta()" @dblclick="abrirCuentas()">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre de la cuenta:</label>
            <input type="text" :value="strNombreCuenta" readonly>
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
            <label class="form-label">Resumido:</label>
            <label for="checkResumido" class="form-switch">
                <input type="checkbox" id="checkResumido" v-model="objFiltros.resumido">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Sin reversión:</label>
            <label for="checkSinReversion" class="form-switch">
                <input type="checkbox" id="checkSinReversion" v-model="objFiltros.sin_reversion">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Consolidado:</label>
            <label for="checkConsolidado" class="form-switch">
                <input type="checkbox" id="checkConsolidado" v-model="objFiltros.consolidado">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cierre:</label>
            <label for="checkCierre" class="form-switch">
                <input type="checkbox" id="checkCierre" v-model="objFiltros.cierre">
                <span></span>
            </label>
        </div>
        <div class="form-control w-40 justify-end">
            <div class="d-flex gap-2 justify-end">
                <button type="button" @click="abrirCuentaTercero()" class="btn btn-primary">Auxiliar por cuenta y tercero</button>
                <button type="button" @click="generar()" class="btn btn-primary">Generar</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">
        Auxiliar por cuenta<span v-if="objReporte">: {{ objReporte.account }} - {{ objReporte.account_name }}</span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Fecha</th>
                    <th>Tipo comp.</th>
                    <th>No. comp.</th>
                    <th>CC</th>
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
                    <td>{{ textoNombrePropio(movimiento.third_party_name) }}</td>
                    <td>{{ textoOracion(movimiento.detail) }}</td>
                    <td class="text-right">{{ movimiento.balance_before_formato }}</td>
                    <td class="text-right">{{ movimiento.debit_formato }}</td>
                    <td class="text-right">{{ movimiento.credit_formato }}</td>
                    <td class="text-right">{{ movimiento.balance_after_formato }}</td>
                </tr>
                <tr v-if="hayMasMovimientos" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrMovimientosVisibles.length }} de {{ objReporte.entries.length }} movimientos…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="6" class="text-right">Totales:</td>
                    <td class="text-right">${{ objReporte.opening_balance_formato }}</td>
                    <td class="text-right">${{ objReporte.total_debits_formato }}</td>
                    <td class="text-right">${{ objReporte.total_credits_formato }}</td>
                    <td class="text-right">${{ objReporte.closing_balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay movimientos de la cuenta en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
