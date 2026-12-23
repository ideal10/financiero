<?php
/**
 * Retenciones Pagos > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y, para activar y
 * desactivar, assets/js/Tesoreria/Recursos/retenciones_pago.js.
 */
headerAdmin($data);
$strNota = 'Edite una retención con doble clic en la fila o con el botón Editar. Las que tienen error no se pueden usar en obligaciones, egresos ni liquidaciones hasta corregirlas.';
$isEstadoAparte = true;
require __DIR__.'/../../_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Retención</th>
                    <th class="text-nowrap" style="width: 1%">Valor</th>
                    <th>Presupuesto</th>
                    <th style="width: 32%">Parametrización</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para editar la retención" @dblclick="abrirFila(fila.code)">
                    <td class="text-center">{{ fila.code }}</td>
                    <td>{{ fila.name }}
                        <div class="celda-secundaria">{{ fila.owner }} · {{ fila.type_label }}</div>
                    </td>
                    <td class="text-right text-nowrap">{{ fila.value }} %</td>
                    <td>
                        <div v-for="cuenta in fila.accounts" :key="cuenta">{{ cuenta }}</div>
                        <div v-if="!fila.accounts.length" class="celda-secundaria">Sin cuenta</div>
                    </td>
<?php require __DIR__.'/../../_listado_anomalias.php'; ?>
                    <td class="text-center"><span :class="fila.active ? 'badge badge-success' : 'panel-formulario__etiqueta'">{{ fila.active ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-primary" :aria-label="(isEscritura ? 'Editar ' : 'Consultar ') + fila.name" @click="abrirFila(fila.code)">{{ isEscritura ? 'Editar' : 'Consultar' }}</button>
                            <template v-if="isEscritura">
                                <button v-if="fila.active" type="button" class="btn btn-sm btn-white" title="Deja de ofrecerse en los procesos nuevos" :aria-label="'Desactivar ' + fila.name" :disabled="isLoading" @click="cambiarEstado(fila)">Desactivar</button>
                                <button v-else-if="!tieneError(fila)" type="button" class="btn btn-sm btn-success" :aria-label="'Activar ' + fila.name" :disabled="isLoading" @click="cambiarEstado(fila)">Activar</button>
                            </template>
                        </div>
                        <div v-if="isEscritura && !fila.active && tieneError(fila)" class="celda-secundaria">Corríjala para activarla</div>
                    </td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="7" class="text-center">{{ isBuscado ? 'No se encontraron retenciones.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
