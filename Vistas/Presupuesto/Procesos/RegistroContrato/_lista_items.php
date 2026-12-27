<?php
/**
 * Registro de contratos: la tabla de los items o artículos escogidos, en el
 * paso Items y en Revisar.
 *
 * @var bool $quitable  si cada línea lleva el botón Quitar
 */
?>
                <div v-if="!listaItems.length" class="panel-formulario__vacio">
                    <strong>{{ isAlmacen ? 'Sin artículos' : 'Sin items' }}</strong>
<?php if ($quitable) { ?>
                    <span>{{ isAlmacen ? 'Búsquelos uno por uno o cárguelos con la plantilla de Excel.' : 'Llene los datos y pulse «Agregar item».' }}</span>
<?php } ?>
                </div>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">No.</th>
                                <th v-if="isAlmacen" style="width: 1%">Código</th>
                                <th>Descripción</th>
                                <th style="width: 1%">Unidad</th>
                                <th style="width: 1%">Cantidad</th>
                                <th style="width: 1%">Valor unitario</th>
                                <th style="width: 1%">Subtotal</th>
<?php if ($quitable) { ?>
                                <th style="width: 1%"></th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in listaItems" :key="index">
                                <td class="text-center">{{ index + 1 }}</td>
                                <td v-if="isAlmacen" class="text-center">{{ item.article_code }}</td>
                                <td>{{ item.description }}</td>
                                <td class="text-center">{{ item.unit }}</td>
                                <td class="text-right">{{ item.quantity }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(item.unit_value) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(subtotal(item)) }}</td>
<?php if ($quitable) { ?>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" title="Quitar de la lista" @click="listaItems.splice(index, 1)">Quitar</button></td>
<?php } ?>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td :colspan="isAlmacen ? 6 : 5" class="text-right">Total</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total(listaItems)) }}</td>
<?php if ($quitable) { ?>
                                <td></td>
<?php } ?>
                            </tr>
                        </tfoot>
                    </table>
                </div>
