<?php
/**
 * Parametrización > Tesorería > Medios de Pago > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y
 * assets/js/Parametrizacion/Tesoreria/medios_pago.js.
 */
headerAdmin(['seccion' => 'Parametrización › Tesorería'] + $data);
$strNota = 'Son los medios sin situación de fondos: lo que se recauda, se paga o se descuenta sin pasar por un banco de la entidad. Abra uno con doble clic.';
$strBuscarEn = 'Nombre, cuenta contable o tercero';
$strFiltrosPropios = __DIR__.'/_filtros.php';
$isEstadoAparte = true;
require dirname(__DIR__, 3).'/Tesoreria/_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Uso</th>
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
                    <th>Cuenta contable</th>
                    <th>Tercero</th>
                    <th style="width: 1%">Documentos</th>
                    <th style="width: 20%">Parametrización</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para abrir el medio de pago" @dblclick="abrirFila(fila.code)">
                    <td>{{ fila.use_label }}</td>
                    <td class="text-center">{{ fila.number }}</td>
                    <td>{{ fila.name }}</td>
                    <td>{{ fila.account || 'Sin cuenta' }}<div class="celda-secundaria">{{ fila.account_name }}</div></td>
                    <td><template v-if="fila.third_party">{{ fila.third_party_name || 'No existe' }}<div class="celda-secundaria">{{ fila.third_party }}</div></template><span v-else class="celda-secundaria">{{ fila.use === 'N' ? 'No aplica' : 'Sin tercero' }}</span></td>
                    <td class="text-center">{{ fila.uses }}</td>
<?php require dirname(__DIR__, 3).'/Tesoreria/_listado_anomalias.php'; ?>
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
                    <td colspan="9" class="text-center">{{ isBuscado ? 'No se encontraron medios de pago.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
