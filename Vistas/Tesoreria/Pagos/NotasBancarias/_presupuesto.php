<?php
/**
 * Los rubros de ingresos que afecta la nota: los que quedarían al guardar o, sin
 * cambios, los guardados (rubrosAfectados).
 */
?>
            <section v-if="hayIngresos || rubrosAfectados.length" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Afectación presupuestal <span class="panel-formulario__contador">{{ rubrosAfectados.length }}</span></h2>
                    <span class="panel-formulario__etiqueta">Recaudo en el presupuesto de ingresos</span>
                </header>
                <p v-if="!rubrosAfectados.length" class="panel-formulario__vacio">{{ textoSinPresupuesto }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Rubro</th>
                                <th>Fuente</th>
                                <th style="width: 1%">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(rubro, index) in rubrosAfectados" :key="index">
                                <td><span class="text-nowrap">{{ rubro.rubro }}</span><div class="celda-secundaria">{{ rubro.rubro_name || 'El rubro no existe en el catálogo de ingresos' }}</div></td>
                                <td>{{ conNombre(rubro.source, rubro.source_name) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(rubro.value) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(rubrosAfectados, 'value')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
