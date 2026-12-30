<?php
/**
 * La ventana para escoger la cuenta contable
 * (assets/js/Parametrizacion/cuentas_contables.js).
 *
 * @var string $strVacio  qué decir cuando no hay ninguna
 */
?>
    <div v-if="isModalCuentas" class="modal" style="display: flex;" @keydown.esc="isModalCuentas = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" class="btn btn-close" aria-label="Cerrar" @click="isModalCuentas = false"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="buscarCuenta">Buscar</label>
                        <input type="search" id="buscarCuenta" ref="buscarCuenta" autocomplete="off" placeholder="Comienzo del código o parte del nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalCuentas }}</strong><template v-if="intTotalCuentas > arrCuentas.length"> · se muestran {{ arrCuentas.length }}, precise la búsqueda</template> · clic en una fila para escoger la cuenta</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th style="width: 1%">Código</th><th>Nombre</th></tr></thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" :class="{ 'fila-seleccionada': cuenta.code === objCuenta.code }" @click="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }} <span v-if="cuenta.code === objCuenta.code" class="badge badge-success">Elegida</span></td>
                                </tr>
                                <tr v-if="!arrCuentas.length"><td colspan="2" class="text-center">{{ isBuscandoCuentas ? 'Buscando…' : '<?= htmlspecialchars($strVacio, ENT_QUOTES, 'UTF-8') ?>' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
