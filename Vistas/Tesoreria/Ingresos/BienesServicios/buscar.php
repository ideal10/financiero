<?php
/**
 * Venta de bienes y servicios > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js.
 */
headerAdmin($data);
$strNota = 'Edite un ingreso con doble clic en la fila. Los que tienen error no se pueden liquidar o se contabilizan incompletos; los que están por revisar funcionan, pero les falta una parte.';
require __DIR__.'/../../_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Ingreso</th>
                    <th>Concepto contable</th>
                    <th>Presupuesto</th>
                    <th style="width: 32%">Parametrización</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para editar el ingreso" @dblclick="abrirFila(fila.code)">
                    <td class="text-center">{{ fila.code }}</td>
                    <td>{{ fila.name }}
                        <div class="celda-secundaria">{{ fila.income_type }}</div>
                    </td>
                    <td>{{ fila.concept }}</td>
                    <td>{{ fila.account }}
                        <div v-if="!fila.account" class="celda-secundaria">Sin cuenta</div>
                        <div v-if="fila.sources.length" class="celda-secundaria">Fuentes: {{ fila.sources.join(', ') }}</div>
                    </td>
<?php require __DIR__.'/../../_listado_anomalias.php'; ?>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="5" class="text-center">{{ isBuscado ? 'No se encontraron ingresos.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
