<?php
/**
 * Registro de contratos: la ventana de búsqueda del CDP, el registro
 * principal, el artículo o la cuenta del contratista. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_ventanas.js.
 */
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal == 'cdp'" class="d-flex flex-wrap">
                        <div class="form-control w-25">
                            <label class="form-label">Área:</label>
                            <select v-model="objFiltroCdp.area" @change="buscarCdps()">
                                <option value="0">Todas</option>
                                <option v-for="area in arrAreas" :key="area.code" :value="area.code">{{ area.name }}</option>
                            </select>
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Fecha inicial:</label>
                            <input type="date" v-model="objFiltroCdp.dateFrom" @change="buscarCdps()">
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Fecha final:</label>
                            <input type="date" v-model="objFiltroCdp.dateTo" @change="buscarCdps()">
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Número:</label>
                            <input type="search" v-model="objFiltroCdp.number" inputmode="numeric" @input="buscarConPausa(buscarCdps)">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Buscar:</label>
                            <input type="search" v-model="strBuscarModal" placeholder="Objeto o BPIN" @input="buscarConPausa(buscarCdps)">
                        </div>
                    </div>
                    <div v-else-if="strModal == 'articulo'" class="d-flex flex-wrap">
                        <div class="form-control">
                            <label class="form-label">Buscar:</label>
                            <input type="search" v-model="strBuscarModal" placeholder="Inicio del código o parte del nombre" @input="buscarConPausa(buscarArticulos)">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label">UNSPSC:</label>
                            <input type="search" v-model="strUnspsc" placeholder="Inicio del código UNSPSC" @input="buscarConPausa(buscarArticulos)">
                        </div>
                        <div class="form-control justify-end" style="width: auto;">
                            <button type="button" class="btn btn-primary" @click="crearArticulo()">Crear artículo</button>
                        </div>
                    </div>
                    <div v-else-if="strModal == 'principal'" class="form-control">
                        <input type="search" v-model="strBuscarModal" placeholder="Consecutivo, contrato, código SECOP, objeto, tercero o supervisor" @input="buscarConPausa(buscarPrincipales)">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cdp'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Vigencia</th>
                                    <th style="width: 1%;">Número</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th>Objeto</th>
                                    <th>BPIN</th>
                                    <th>Área</th>
                                    <th class="text-nowrap">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in arrModal" :key="cdp.fiscalYear + '-' + cdp.number" class="cursor-pointer" title="Clic para escoger el CDP" @click="elegirCdp(cdp)">
                                    <td class="text-center">{{ cdp.fiscalYear }}</td>
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td class="text-center">{{ fechaDmy(cdp.date) }}</td>
                                    <td>{{ cdp.purpose }}</td>
                                    <td class="text-center">{{ cdp.bpin }}</td>
                                    <td>{{ cdp.areaName }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'principal'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Consecutivo</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th>Contrato</th>
                                    <th>Código SECOP</th>
                                    <th style="width: 35%;">Objeto</th>
                                    <th>Tercero</th>
                                    <th>Supervisor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="registro in arrModal" :key="registro.id" class="cursor-pointer" title="Clic para escoger el registro principal" @click="elegirPrincipal(registro)">
                                    <td class="text-center">{{ registro.number }}</td>
                                    <td class="text-center">{{ fechaDmy(registro.date) }}</td>
                                    <td class="text-center">{{ registro.contractNumber }}</td>
                                    <td class="text-center">{{ registro.secopCode }}</td>
                                    <td>{{ registro.purpose }}</td>
                                    <td>{{ registro.thirdParty ? registro.thirdParty + ' - ' + registro.thirdPartyName : '' }}</td>
                                    <td>{{ registro.supervisor ? registro.supervisor + ' - ' + registro.supervisorName : '' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'articulo'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th style="width: 1%;">UNSPSC</th>
                                    <th>Nombre</th>
                                    <th style="width: 1%;">Unidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="articulo in arrModal" :key="articulo.code" class="cursor-pointer" title="Clic para escoger el artículo" @click="elegirArticulo(articulo)">
                                    <td class="text-center">{{ articulo.code }}</td>
                                    <td class="text-center">{{ articulo.unspsc }}</td>
                                    <td>{{ articulo.name }}</td>
                                    <td class="text-center">{{ articulo.unit }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'banco'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Tipo de cuenta</th>
                                    <th>Banco</th>
                                    <th style="width: 25%;">Número de cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrModal" :key="cuenta.number" class="cursor-pointer" title="Clic para escoger la cuenta" @click="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td>{{ cuenta.bankName }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrModal.length" class="text-center fw-normal">{{ isLoading ? 'Buscando…' : mensajeModalVacio }}</p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }} - Resultados: {{ intTotalModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="paginaModal(1)">&lt;&lt;</li>
                            <li v-show="intPaginaModal > 1" @click="paginaModal(intPaginaModal - 1)">&lt;</li>
                            <li v-for="pagina in botones(intPaginaModal, intPaginasModal)" :key="pagina" :class="intPaginaModal == pagina ? 'active' : ''" @click="paginaModal(pagina)">{{ pagina }}</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="paginaModal(intPaginaModal + 1)">&gt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="paginaModal(intPaginasModal)">&gt;&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
