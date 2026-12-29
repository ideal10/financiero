<?php
/**
 * CHIP > CGN2005_002 Operaciones recíprocas, automáticas y acumuladas. Datos y
 * métodos: assets/js/Informes/Contabilidad/chip_reciprocas.js.
 */
headerAdmin(['seccion' => true] + $data);
require __DIR__.'/_periodo.php';
?>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} filas</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Cuenta</th>
                    <th style="width: 1%">Código entidad</th>
                    <th style="width: 1%">Saldo final</th>
                    <th style="width: 1%">Corriente</th>
                    <th style="width: 1%">No corriente</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fila, i) in arrFilas" :key="i" :class="{ 'fw-bold bg-gray': fila.comprobante.length < 6 }">
                    <td class="text-nowrap">{{ fila.comprobante }}</td>
                    <td>{{ fila.nombre }}</td>
                    <td class="text-center text-nowrap">{{ fila.comprobante.length === 6 ? fila.tercero : '' }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.saldo) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.tipo === 0 ? fila.saldo_chip : 0) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.tipo === 1 ? fila.saldo_chip : 0) }}</td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td colspan="6" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="3" class="p-1 text-right">Total:</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(intTotal) }}</td>
                    <td colspan="2" class="p-1"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
