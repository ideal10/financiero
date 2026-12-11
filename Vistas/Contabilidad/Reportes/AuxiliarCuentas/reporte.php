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
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Cuenta inicial:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" inputmode="numeric" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombre('cuenta')" @dblclick="abrirCuentas('cuenta')">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta final:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" inputmode="numeric" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @change="buscarNombre('cuenta2')" @dblclick="abrirCuentas('cuenta2')">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objNombres.cuenta2" readonly>
        </div>
    </div>
    <div class="d-flex flex-wrap mb-3">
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
            <label class="form-label">Consolidado:</label>
            <label for="checkConsolidado" class="form-switch">
                <input type="checkbox" id="checkConsolidado" v-model="objFiltros.consolidado">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Resumido:</label>
            <label for="checkResumido" class="form-switch">
                <input type="checkbox" id="checkResumido" v-model="objFiltros.resumido">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Sin reversión:</label>
            <div class="d-flex align-items-center justify-between gap-2">
                <label for="checkSinReversion" class="form-switch">
                    <input type="checkbox" id="checkSinReversion" v-model="objFiltros.sin_reversion">
                    <span></span>
                </label>
                <button type="button" @click="generar()" class="btn btn-primary">Generar</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">Auxiliar por cuenta</h2>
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
                <template v-for="(fila, index) in arrFilasVisibles" :key="index">
                    <tr v-if="fila.esCuenta" class="fw-bold bg-gray fila-movimiento">
                        <td>{{ fila.account }}</td>
                        <td colspan="9">{{ textoOracion(fila.name) }}</td>
                    </tr>
                    <tr v-else class="fila-movimiento">
                        <td class="text-center text-nowrap">{{ fila.date }}</td>
                        <td>{{ textoOracion(fila.voucher_type_name) }}</td>
                        <td v-if="fila.voucher_category !== ''" class="text-center cursor-pointer text-primary" title="Doble clic para ver el comprobante" @dblclick="abrirComprobante(fila)">{{ fila.voucher_number }}</td>
                        <td v-else class="text-center">{{ fila.voucher_number }}</td>
                        <td class="text-center">{{ fila.cost_center }}</td>
                        <td>{{ textoNombrePropio(fila.third_party_name) }}</td>
                        <td>{{ textoOracion(fila.detail) }}</td>
                        <td class="text-right">{{ fila.balance_before_formato }}</td>
                        <td class="text-right">{{ fila.debit_formato }}</td>
                        <td class="text-right">{{ fila.credit_formato }}</td>
                        <td class="text-right">{{ fila.balance_after_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="6" class="text-right">Totales:</td>
                    <td class="text-right">$0.00</td>
                    <td class="text-right">${{ objReporte.total_debits_formato }}</td>
                    <td class="text-right">${{ objReporte.total_credits_formato }}</td>
                    <td class="text-right">$0.00</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.accounts.length == 0" class="text-center fw-normal">No hay movimientos de las cuentas en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
