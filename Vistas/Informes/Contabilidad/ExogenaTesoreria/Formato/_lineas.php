<?php
/**
 * Las líneas de un documento (generado o guardado). La última sección de la
 * caja, para que la tabla se desplace sola. El código interno se escribe o se
 * escoge de la lista.
 *
 * @var array{formato: string} $data
 */
$conTipo = $data['formato'] === 'formato-2276';
$columnas = $conTipo ? 12 : 11;
?>
    <datalist id="codigosInternos">
        <option v-for="codigo in arrCodigos" :key="codigo.code" :value="codigo.code">{{ codigo.name }}</option>
    </datalist>
    <div class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} {{ arrFilas.length === 1 ? 'línea' : 'líneas' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th style="width: 1%">Egreso</th>
<?php if ($conTipo) { ?>
                    <th style="width: 1%">Tipo</th>
<?php } ?>
                    <th style="width: 1%">Orden</th>
                    <th style="width: 1%">Documento</th>
                    <th>Tercero</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Retención en la fuente</th>
                    <th style="width: 1%">ReteIVA</th>
                    <th>Descripción</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fila, i) in arrFilas" :key="i">
                    <td>
                        <input v-if="isEditable" type="text" class="text-center" maxlength="5" size="5" list="codigosInternos" :aria-label="'Código de la línea ' + (i + 1)" v-model.trim="arrConceptos[i]">
                        <span v-else>{{ arrConceptos[i] }}</span>
                    </td>
                    <td class="text-center text-nowrap">{{ fila.egreso }}</td>
<?php if ($conTipo) { ?>
                    <td class="text-center text-nowrap">{{ fila.tipo }}</td>
<?php } ?>
                    <td class="text-center text-nowrap">{{ fila.orden }}</td>
                    <td class="text-nowrap">{{ fila.tercero }}</td>
                    <td>{{ fila.nombre }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(fila.fecha) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.valor) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.retefte) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.reteiva) }}</td>
                    <td>{{ fila.descripcion }}</td>
                    <td class="text-center text-nowrap">{{ fila.estado }}</td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td colspan="<?= $columnas ?>" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="<?= $columnas - 5 ?>" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.valor) }}</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.retefte) }}</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.reteiva) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
