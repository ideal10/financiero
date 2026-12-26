<?php
/**
 * Las ventanas para escoger la obligación (se busca en el servidor) y el concepto
 * de un gasto. Van antes de page-scroll-body.
 */
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionCatalog;

?>
    <div v-if="isModalObligaciones" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Comisiones por legalizar</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalObligaciones = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="obligacionTexto">Buscar</label>
                        <input type="search" id="obligacionTexto" ref="buscarObligacion" placeholder="Número, objeto o beneficiario" v-model="strBuscarObligacion" @input="buscarAlEscribir()">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ arrObligaciones.length }}</strong><template v-if="arrObligaciones.length >= <?= LegalizacionComisionCatalog::SEARCH_LIMIT ?>"> · se muestran las más recientes, precise la búsqueda</template> · clic en una fila para escoger la obligación</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Obligación</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Beneficiario</th>
                                    <th>Objeto</th>
                                    <th style="width: 1%">Por legalizar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="obligacion in arrObligaciones" :key="obligacion.number" class="cursor-pointer" :class="{ 'fila-seleccionada': obligacion.number === objObligacion?.number }" title="Clic para escogerla" @click="elegirObligacion(obligacion)">
                                    <td class="text-center fw-bold">{{ obligacion.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(obligacion.date) }}</td>
                                    <td>{{ obligacion.third_party_name }}<div class="celda-secundaria">{{ obligacion.third_party }}</div></td>
                                    <td>{{ obligacion.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(obligacion.balance) }}</td>
                                </tr>
                                <tr v-if="!arrObligaciones.length">
                                    <td colspan="5" class="text-center">{{ isBuscandoObligaciones ? 'Buscando…' : strBuscarObligacion ? 'No hay comisiones por legalizar que coincidan con la búsqueda.' : 'No hay comisiones por legalizar. Una obligación aparece aquí si al crearla se marcó como comisión.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="isModalConceptos" class="modal" style="display: flex;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Conceptos de legalización</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalConceptos = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="conceptoTexto">Buscar</label>
                        <input type="search" id="conceptoTexto" ref="buscarConcepto" placeholder="Código o nombre" v-model="strBuscarConcepto" @keyup.enter="conceptosFiltrados.length === 1 && elegirConcepto(conceptosFiltrados[0])">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ conceptosFiltrados.length }}</strong> · clic en una fila para escoger el concepto</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="concepto in conceptosFiltrados" :key="concepto.code" class="cursor-pointer" :class="{ 'fila-seleccionada': concepto.code === objConcepto?.code }" title="Clic para escogerlo" @click="elegirConcepto(concepto)">
                                    <td class="text-center fw-bold">{{ concepto.code }}</td>
                                    <td>{{ concepto.name }}</td>
                                </tr>
                                <tr v-if="!conceptosFiltrados.length">
                                    <td colspan="2" class="text-center">{{ arrConceptos.length ? 'No hay coincidencias en la búsqueda.' : 'No hay conceptos de legalización: se crean en Contabilidad, en la programación contable de Tesorería.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
