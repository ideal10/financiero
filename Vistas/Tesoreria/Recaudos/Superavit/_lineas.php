<?php
/**
 * The income lines of a stored surplus, for Ver (read-only) and Editar
 * (editable values, $editable = true).
 */
?>
        <h2 class="titulos m-0 mt-2">Ingresos</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th class="text-nowrap">Vigencia del gasto</th>
                        <th class="text-nowrap">Cuin/Bienes/Servicios</th>
                        <th>Clasificador</th>
<?php if ($editable) { ?>
                        <th class="text-nowrap">Valor adicionado</th>
<?php } ?>
                        <th class="text-nowrap" style="width: 18%;">Valor ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in objSuperavit.lines" :key="linea.id">
                        <td>{{ linea.account }}</td>
                        <td>{{ linea.source }}</td>
                        <td class="text-center">{{ linea.expense_validity }}</td>
                        <td>{{ linea.classifier }}</td>
                        <td>{{ linea.surplus_classifier }}</td>
<?php if ($editable) { ?>
                        <td class="text-right text-nowrap">${{ $formatNumber(objTopes[linea.id] ?? linea.value) }}</td>
                        <td><input type="number" class="text-right" min="0" step="any" v-model.number="linea.typed" :class="{ 'text-danger fw-bold': fueraDeRango(linea.typed, objTopes[linea.id] ?? linea.value) }"></td>
<?php } else { ?>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
<?php } ?>
                    </tr>
                    <tr v-if="!objSuperavit.lines.length">
                        <td colspan="<?= $editable ? 7 : 6 ?>" class="text-center">El superávit no tiene ingresos.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="<?= $editable ? 6 : 5 ?>" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(<?= $editable ? 'totalEdicion' : 'objSuperavit.lines_total' ?>) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
