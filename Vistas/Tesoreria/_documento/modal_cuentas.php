<?php
/**
 * La ventana para escoger una cuenta bancaria de la entidad, la misma en todas
 * las pantallas. Va antes de page-scroll-body. La pantalla pone isModalCuentas,
 * strBuscarCuenta, cuentasFiltradas (assets/js/Tesoreria/cuentas_bancarias.js),
 * objCuenta y elegirCuenta().
 *
 * Opcionales: $cuentaElegida, si la elegida no está en objCuenta, y $saldoMinimo,
 * que agrega la columna Saldo (cuenta.balance, si la trae) y pone en rojo los
 * menores que él. Las dos son expresiones de Vue. $cuentaQuitable, para un
 * filtro, que se puede dejar vacío: llama a elegirCuenta(null).
 */
$cuentaElegida ??= 'objCuenta';
$saldoMinimo ??= '';
$cuentaQuitable ??= false;
?>
    <div v-if="isModalCuentas" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas bancarias</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="cuentaTexto">Buscar</label>
                        <input type="search" id="cuentaTexto" ref="buscarCuenta" placeholder="Número, banco, nombre o cuenta contable" v-model="strBuscarCuenta" @keyup.enter="cuentasFiltradas.length === 1 && elegirCuenta(cuentasFiltradas[0])">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ cuentasFiltradas.length }}</strong> · clic en una fila para escoger la cuenta</span>
<?php if ($cuentaQuitable) { ?>
                        <button v-if="<?= $cuentaElegida ?>" type="button" class="btn btn-white btn-sm" title="Deja el campo vacío" @click="elegirCuenta(null)">Quitar la elegida</button>
<?php } ?>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número de cuenta</th>
                                    <th>Banco</th>
                                    <th>Cuenta contable</th>
                                    <th style="width: 1%">Tipo</th>
<?php if ($saldoMinimo !== '') { ?>
                                    <th style="width: 1%">Saldo</th>
<?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.account + cuenta.number" class="cursor-pointer" :class="{ 'fila-seleccionada': cuenta.account === <?= $cuentaElegida ?>?.account }" title="Clic para escoger la cuenta" @click="elegirCuenta(cuenta)">
                                    <td class="text-nowrap fw-bold">{{ cuenta.number }}</td>
                                    <td>{{ cuenta.holder_name }}<div class="celda-secundaria">{{ cuenta.holder }}</div></td>
                                    <td>{{ cuenta.account }}<div class="celda-secundaria">{{ cuenta.account_name }}</div></td>
                                    <td class="text-center">{{ cuenta.type }}</td>
<?php if ($saldoMinimo !== '') { ?>
                                    <td class="text-right text-nowrap" :class="{ 'text-danger': cuenta.balance < <?= $saldoMinimo ?> }">{{ cuenta.balance === undefined ? '—' : '$' + $formatNumber(cuenta.balance) }}</td>
<?php } ?>
                                </tr>
                                <tr v-if="!cuentasFiltradas.length">
                                    <td colspan="<?= $saldoMinimo === '' ? 4 : 5 ?>" class="text-center">No hay cuentas activas que coincidan con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
