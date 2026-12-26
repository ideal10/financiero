<?php
/**
 * La ventana de búsqueda de obligaciones de Crear. Va
 * antes de page-scroll-body.
 */
?>
    <div v-show="isModalObligaciones" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Obligaciones de comisión por devolver</h5>
                    <button type="button" @click="isModalObligaciones = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar" placeholder="Número, objeto o beneficiario" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Obligación</th>
                                    <th>Objeto</th>
                                    <th>Beneficiario</th>
                                    <th class="text-nowrap" style="width: 1%">Por devolver</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="obligacion in arrObligaciones" :key="obligacion.number" class="cursor-pointer" title="Clic para escoger" @click="elegirObligacion(obligacion)">
                                    <td class="text-center">{{ obligacion.number }}</td>
                                    <td>{{ obligacion.purpose }}</td>
                                    <td>{{ obligacion.third_party }}<div class="celda-secundaria">{{ obligacion.third_party_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(obligacion.balance) }}<div v-if="obligacion.refunded > 0" class="celda-secundaria">Ya devolvió ${{ $formatNumber(obligacion.refunded) }}</div></td>
                                </tr>
                                <tr v-if="!arrObligaciones.length">
                                    <td colspan="4" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay obligaciones de comisión con dinero por devolver que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="arrObligaciones.length >= <?= \Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran las más recientes; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
