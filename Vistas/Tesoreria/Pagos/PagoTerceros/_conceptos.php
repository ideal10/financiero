<?php
/**
 * El contenido de la tabla de lo que se paga: un renglón por concepto, que se
 * abre para ver los documentos en que se retuvo o se recaudó.
 *
 * @var string $grupos  la lista de Vue, como la da PagoLinea::byConcept()
 * @var string $total  la expresión de Vue con el total
 * @var bool $quitar  si cada concepto se puede quitar
 */
$columnas = $quitar ? 5 : 4;
?>
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Tipo</th>
                                    <th>Concepto</th>
                                    <th style="width: 1%">Documentos</th>
                                    <th style="width: 1%">Valor</th>
<?php if ($quitar) { ?>
                                    <th style="width: 1%">Acciones</th>
<?php } ?>
                                </tr>
                            </thead>
                            <tbody v-for="grupo in <?= $grupos ?>" :key="clave(grupo)">
                                <tr>
                                    <td>{{ nombreTipo(grupo.kind) }}</td>
                                    <td>{{ conNombre(grupo.code, grupo.name) }}<div v-if="grupo.destination_label" class="celda-secundaria">{{ grupo.destination_label }}</div></td>
                                    <td class="text-center"><button v-if="grupo.lines.length" type="button" class="btn btn-sm btn-white text-nowrap" :aria-expanded="arrAbiertos.includes(clave(grupo))" @click="alternar(grupo)">{{ arrAbiertos.includes(clave(grupo)) ? 'Ocultar' : 'Ver' }} {{ grupo.lines.length }}</button></td>
                                    <td class="text-right text-nowrap">{{ grupo.is_pending ? 'Calculando…' : '$' + $formatNumber(grupo.total) }}</td>
<?php if ($quitar) { ?>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + grupo.name" title="Quitar" @click="quitarConcepto(grupo)">X</button></td>
<?php } ?>
                                </tr>
                                <tr v-if="arrAbiertos.includes(clave(grupo))">
                                    <td colspan="<?= $columnas ?>">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr class="text-center">
                                                    <th>Documento</th>
                                                    <th style="width: 1%">Fecha</th>
                                                    <th class="text-nowrap" style="width: 1%">Centro de costo</th>
                                                    <th style="width: 1%">Cuenta</th>
                                                    <th style="width: 1%">Valor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(linea, index) in grupo.lines" :key="index">
                                                    <td>{{ linea.source || 'No quedó guardado' }}</td>
                                                    <td class="text-center text-nowrap">{{ linea.date ? fechaCorta(linea.date) : '—' }}</td>
                                                    <td class="text-center">{{ linea.cost_center }}</td>
                                                    <td>{{ linea.account }}</td>
                                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(<?= $total ?>) }}</td>
<?php if ($quitar) { ?>
                                    <td></td>
<?php } ?>
                                </tr>
                            </tfoot>
