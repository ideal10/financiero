<?php
/**
 * La ventana con los rubros del banco en la vigencia del acto. Va antes de
 * page-scroll-body.
 */
?>
    <div v-if="strModal === 'rubros'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strLado === 'C' ? 'Créditos' : strLado === 'R' ? 'Contracréditos' : 'Rubros' }}: proyectos inscritos con recursos en {{ objActo.vigencia }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" placeholder="BPIN, proyecto, indicador o fuente" v-model="strBuscarModal" @keyup.enter="buscarRubros(1)" @search="buscarRubros(1)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="buscarRubros(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para agregarla</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Proyecto</th>
                                    <th>Indicador y meta</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Saldo</th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrModal" :key="llave(fila)" class="cursor-pointer" @click="agregarLinea(fila)">
                                    <td>{{ fila.bpin }}<div class="celda-secundaria">{{ fila.nombre_proyecto }}</div></td>
                                    <td>{{ fila.indicador }}<template v-if="fila.meta"> · Meta {{ fila.meta }}</template><div class="celda-secundaria">{{ fila.nombre_indicador }}</div></td>
                                    <td>{{ fila.fuente }} · {{ fila.medio_pago }}<div class="celda-secundaria">{{ fila.nombre_fuente }}</div></td>
                                    <td class="text-right text-nowrap">{{ dinero(fila.saldo) }}</td>
                                    <td class="text-center"><span v-if="estaAgregada(fila)" class="badge badge-success">Agregado</span></td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay rubros que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarRubros(intPaginaModal - 1)">&lt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarRubros(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
