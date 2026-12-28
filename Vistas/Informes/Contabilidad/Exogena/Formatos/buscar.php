<?php
/**
 * Información Exógena > Configurar formatos > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y
 * assets/js/Informes/Contabilidad/exogena_formatos.js.
 */
headerAdmin(['seccion' => true] + $data);
$strNota = 'Qué columnas muestra cada formato y qué cuentas suma cada una. Los que tienen error no generan bien el informe. Abra uno con doble clic.';
require dirname(__DIR__, 4).'/Tesoreria/_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Formato</th>
                    <th>Nombre</th>
                    <th style="width: 1%" class="text-nowrap">Columnas visibles</th>
                    <th style="width: 1%">Cuentas</th>
                    <th style="width: 32%">Parametrización</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para abrirlo" tabindex="0" @dblclick="abrirFila(fila.code)" @keydown.enter.self="abrirFila(fila.code)">
                    <td class="text-center text-nowrap">{{ fila.code }}</td>
                    <td>{{ fila.name }}</td>
                    <td class="text-center">{{ fila.columns }}</td>
                    <td class="text-center">{{ fila.accounts }}</td>
<?php require dirname(__DIR__, 4).'/Tesoreria/_listado_anomalias.php'; ?>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="5" class="text-center">{{ isBuscado ? 'No se encontraron formatos configurados.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
