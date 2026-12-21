<?php
/**
 * The pickers of Crear and Ver: the third parties, the incomes and the
 * sources of the income chosen, one at a time (strModal).
 */
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ objModales[strModal]?.titulo }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'fuentes'" class="form-control">
                        <input type="search" :placeholder="objModales[strModal]?.placeholder" v-model="strBuscarModal" @input="buscarAlEscribir()" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'terceros'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" @dblclick="elegirTercero(tercero)" title="Doble clic para elegir el tercero">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'ingresos'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="ingreso in ingresosFiltrados" :key="ingreso.code" class="cursor-pointer" :class="{ 'text-muted': !ingreso.usable }" @dblclick="elegirIngreso(ingreso)" :title="ingreso.usable ? 'Doble clic para elegir el ingreso' : 'Este ingreso no está parametrizado'">
                                    <td class="text-center">{{ ingreso.code }}</td>
                                    <td>{{ ingreso.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fuente in objIngreso.sources" :key="fuente.code" class="cursor-pointer" @dblclick="elegirFuente(fuente)" title="Doble clic para elegir la fuente">
                                    <td class="text-center">{{ fuente.code }}</td>
                                    <td>{{ fuente.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="strModal == 'terceros' && arrTerceros.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                        <p v-else-if="strModal == 'ingresos' && ingresosFiltrados.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
