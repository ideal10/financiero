    <div v-show="isModalOrdenes" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Órdenes de pago por pagar</h5>
                    <button type="button" @click="isModalOrdenes = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Busca número, beneficiario o concepto" v-model="strBuscarModal" @keyup.enter="getOrdenes()" @search="getOrdenes()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%;">Orden</th>
                                    <th style="width: 1%;">Vigencia</th>
                                    <th>Beneficiario</th>
                                    <th>Concepto</th>
                                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="orden in arrOrdenes" :key="orden.number" class="cursor-pointer" @dblclick="elegirOrden(orden.number)">
                                    <td class="text-center">{{ orden.number }}</td>
                                    <td class="text-center">{{ orden.fiscal_year }}</td>
                                    <td>{{ orden.third_party }} - {{ orden.name }}</td>
                                    <td>{{ orden.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(orden.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrOrdenes.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php
$saldoMinimo = 'objOrden?.net_value';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
