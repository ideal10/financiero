<?php
/**
 * Información Exógena > Configurar conceptos > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y
 * assets/js/Informes/Contabilidad/exogena_conceptos.js.
 */
headerAdmin(['seccion' => true] + $data);
$strNota = 'Las cuentas contables con las que se reporta cada concepto. Al cambiarlas, revise y guarde también el formato. Abra uno con doble clic.';
$isEstadoAparte = true;
require dirname(__DIR__, 4).'/Tesoreria/_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Formato</th>
                    <th style="width: 1%">Concepto</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Cuentas</th>
                    <th style="width: 28%">Parametrización</th>
                    <th style="width: 1%">Estado</th>
                    <th v-if="isEscritura" style="width: 1%">Activar</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.id" :ref="'fila-' + fila.id" class="cursor-pointer" :class="{ 'fila-seleccionada': String(fila.id) === strMarcado }" title="Doble clic para abrirlo" tabindex="0" @dblclick="abrirFila(fila.id)" @keydown.enter.self="abrirFila(fila.id)">
                    <td class="text-center text-nowrap">{{ fila.format || '—' }}</td>
                    <td class="text-center text-nowrap">{{ fila.concept }}</td>
                    <td>{{ fila.name }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(fila.date) }}</td>
                    <td class="text-center">{{ fila.accounts }}</td>
<?php require dirname(__DIR__, 4).'/Tesoreria/_listado_anomalias.php'; ?>
<?php require dirname(__DIR__).'/_fila_estado.php'; ?>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td :colspan="isEscritura ? 8 : 7" class="text-center">{{ isBuscado ? 'No se encontraron conceptos configurados.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
