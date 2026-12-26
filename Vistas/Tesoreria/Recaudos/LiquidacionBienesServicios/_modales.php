<?php
/**
 * La ventana de búsqueda de contribuyentes y de ingresos de Crear. Va antes
 * de page-scroll-body.
 */
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'terceros' ? 'Contribuyentes' : 'Ingresos por venta de bienes y servicios' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarModal" aria-label="Buscar" :placeholder="strModal == 'terceros' ? 'Documento o nombre' : 'Código, nombre o rubro (completo o una parte)'" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">{{ strModal == 'terceros' ? 'Documento' : 'Código' }}</th>
                                    <th>Nombre</th>
                                    <th v-if="strModal == 'ingresos'" style="width: 1%">IVA</th>
                                    <th v-if="strModal == 'ingresos'" style="width: 1%">Parametrización</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.code ?? item.document" class="cursor-pointer" title="Clic para escoger" @click="elegirModal(item)">
                                    <td class="text-center text-nowrap">{{ item.code ?? item.document }}</td>
                                    <td>{{ item.name }}
                                        <div v-for="rubro in (item.rubros ?? []).slice(0, 2)" :key="rubro.rubro" class="celda-secundaria" :title="rubro.rubro_name">Rubro: {{ rubro.rubro.replace('{seccion}', 'Sección') }}</div>
                                        <div v-if="(item.rubros ?? []).length > 2" class="celda-secundaria">y {{ item.rubros.length - 2 }} rubros más</div>
                                    </td>
                                    <td v-if="strModal == 'ingresos'" class="text-center text-nowrap">{{ item.taxed ? 'Gravado' : 'No gravado' }}</td>
                                    <td v-if="strModal == 'ingresos'" class="text-center">
                                        <span class="badge" :class="item.parametrized ? 'badge-success' : 'badge-danger'">{{ item.parametrized ? 'Completa' : 'Incompleta' }}</span>
                                    </td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="4" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay coincidencias en la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="strModal == 'terceros' && arrModal.length >= <?= \Modules\Contabilidad\TerceroSearch::LIMIT ?>" class="text-center fw-normal">Hay más contribuyentes; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
