<?php
/**
 * Los proyectos inscritos con recursos en el año de la solicitud. Va antes de page-scroll-body.
 */
?>
    <div v-if="strModal === 'proyectos'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Proyectos inscritos con recursos en {{ strFecha.slice(0, 4) }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" placeholder="BPIN, nombre o código del programa" v-model="strBuscarModal" @keyup.enter="buscarProyectos(1)" @search="buscarProyectos(1)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="buscarProyectos(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para elegir</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">BPIN</th>
                                    <th>Proyecto</th>
                                    <th>Programa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrModal" :key="fila.id" class="cursor-pointer" @click="elegirProyecto(fila)">
                                    <td class="fw-bold">{{ fila.bpin }}</td>
                                    <td>{{ fila.objeto }}</td>
                                    <td>{{ fila.programa }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="3" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay proyectos inscritos que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarProyectos(intPaginaModal - 1)">&lt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarProyectos(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
