<?php
/**
 * Recursos > Notas Bancarias > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y, para activar y desactivar,
 * assets/js/Tesoreria/Recursos/codigos_notas_bancarias.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recursos'] + $data);
$strNota = 'Son los códigos de lo que cobra o abona el banco, con los que se hacen las Notas DB y CR. Los que tienen error no se pueden usar o entran mal al presupuesto. Abra uno con doble clic.';
$isEstadoAparte = true;
require dirname(__DIR__, 2).'/_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
                    <th>Contabilidad</th>
                    <th>Presupuesto</th>
                    <th style="width: 1%">Notas</th>
                    <th style="width: 28%">Parametrización</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para abrir el código" @dblclick="abrirFila(fila.code)">
                    <td class="text-center">{{ fila.code }}</td>
                    <td>{{ fila.name }}<div class="celda-secundaria">{{ fila.type_label }}</div></td>
                    <td>{{ fila.concept }}<div class="celda-secundaria">{{ fila.accounts.length ? 'Cuenta ' + fila.accounts.join(', ') : 'Sin cuenta contable' }}</div></td>
                    <td>
                        <template v-if="fila.budget">{{ fila.budget }}<div class="celda-secundaria">Fuente {{ fila.source || 'sin definir' }}</div></template>
                        <span v-else class="celda-secundaria">{{ fila.type === 'G' ? 'No aplica' : 'Sin rubro' }}</span>
                    </td>
                    <td class="text-center text-nowrap">{{ fila.uses }}<div v-if="fila.last_use" class="celda-secundaria">Última {{ fechaCorta(fila.last_use) }}</div></td>
<?php require dirname(__DIR__, 2).'/_listado_anomalias.php'; ?>
                    <td class="text-center"><span :class="fila.active ? 'badge badge-success' : 'panel-formulario__etiqueta'">{{ fila.active ? 'Activo' : 'Inactivo' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-primary" :aria-label="'Ver ' + fila.name" @click="abrirFila(fila.code)">Ver</button>
                            <template v-if="isEscritura">
                                <button type="button" class="btn btn-sm btn-white" :aria-label="'Editar ' + fila.name" @click="abrirEditar(fila.code)">Editar</button>
                                <button type="button" class="btn btn-sm" :class="fila.active ? 'btn-white' : 'btn-success'" :aria-label="(fila.active ? 'Desactivar ' : 'Activar ') + fila.name" :disabled="isLoading" @click="cambiarEstado(fila)">{{ fila.active ? 'Desactivar' : 'Activar' }}</button>
                            </template>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="8" class="text-center">{{ isBuscado ? 'No se encontraron códigos.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
