<?php
/**
 * Los ingresos del superávit (arrLineas), con su rubro presupuestal y el valor
 * que se recauda, que se escribe en Crear y en Ver si se puede cambiar.
 *
 * @var array<string, mixed> $data  tipo_pagina y editable
 */
$esCrear = $data['tipo_pagina'] === 1;
$esEditable = $esCrear || $data['editable'];
$columnas = $esCrear ? 5 : ($esEditable ? 4 : 3);
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Ingresos que se recaudan <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio">{{ textoSinIngresos }}</p>
                <template v-else>
                    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': objNotaPresupuesto.isAlerta }">{{ objNotaPresupuesto.texto }}</p>
<?php if ($esEditable) { ?>
                    <p v-if="intFueraDelBalance > 0" class="nota-ayuda nota-ayuda--alerta">{{ intFueraDelBalance === 1 ? 'Hay 1 ingreso que no es' : 'Hay ' + intFueraDelBalance + ' ingresos que no son' }} de recursos del balance (1.2.10). Si ese dinero también se registra en otro recaudo, sumaría dos veces en la ejecución.
                        <button type="button" class="btn btn-sm btn-white" @click="dejarSoloBalance()">Dejar{{ intFueraDelBalance === 1 ? 'lo' : 'los' }} en 0</button>
                    </p>
<?php } ?>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro presupuestal</th>
                                    <th>Fuente</th>
<?php if ($esCrear) { ?>
                                    <th class="text-nowrap" style="width: 1%">Adicionado</th>
                                    <th class="text-nowrap" style="width: 1%">Ya recaudado</th>
<?php } elseif ($esEditable) { ?>
                                    <th class="text-nowrap" style="width: 1%">Máximo</th>
<?php } ?>
                                    <th style="width: 13rem">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="linea in arrLineas" :key="linea.id">
                                    <td><span class="text-nowrap">{{ linea.rubro }}</span><div class="celda-secundaria">{{ linea.rubro_name }}</div><div v-if="!linea.is_balance" class="celda-secundaria">No es de recursos del balance</div></td>
                                    <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.source_name }}</div></td>
<?php if ($esCrear) { ?>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.collected) }}</td>
<?php } elseif ($esEditable) { ?>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.ceiling) }}</td>
<?php } ?>
<?php if ($esEditable) { ?>
                                    <td>
                                        <div class="form-control p-0">
                                            <input type="text" class="text-right" :class="{ 'text-danger fw-bold': isPasada(linea) }" inputmode="decimal" :aria-label="'Valor de ' + linea.rubro" :title="linea.ceiling > 0 ? 'Hasta $' + $formatNumber(linea.ceiling) : 'Ya se recaudó todo'" :disabled="linea.ceiling <= 0" :value="linea.typed" @input="escribirValor(linea, $event)">
                                        </div>
                                    </td>
<?php } else { ?>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
<?php } ?>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="<?= $columnas - 1 ?>" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(dblTotal) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </template>
            </section>
