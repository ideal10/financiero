<?php
/**
 * Recaudo Impuestos > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js.
 */
headerAdmin($data);
$strNota = 'Edite un ingreso con doble clic en la fila. Los que tienen error no se pueden recaudar hasta corregirlos; los que están por revisar funcionan, pero les falta algo por definir.';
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
                        <div class="celda-secundaria">{{ [fila.type_label, fila.income_type, fila.owner, fila.destination].filter(Boolean).join(' · ') }}</div>
                    </td>
                    <td><div v-for="concepto in fila.concepts" :key="concepto">{{ concepto }}</div></td>
                    <td>
                        <div v-for="cuenta in fila.accounts" :key="cuenta">{{ cuenta }}</div>
                        <div v-if="!fila.accounts.length" class="celda-secundaria">{{ fila.affects_budget === 'No' ? 'No afecta presupuesto' : 'Sin cuenta' }}</div>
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
