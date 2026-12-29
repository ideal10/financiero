<?php
/**
 * CHIP > Validar saldos. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_validar_saldos.js.
 */
headerAdmin(['seccion' => true] + $data);
require __DIR__.'/_periodo.php';
?>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} cuentas · {{ intDiferencias }} con diferencia · CHIP de {{ strPeriodoChip }}</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Cuenta</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Saldo inicial balance <template v-if="objGenerado">{{ strPeriodoBalance }}</template></th>
                    <th style="width: 1%">Saldo final CHIP <template v-if="objGenerado">{{ strPeriodoChip }}</template></th>
                    <th style="width: 1%">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.account" :class="{ 'fw-bold': !fila.isDetail, 'bg-yellow': fila.differs }">
                    <td class="text-nowrap">{{ fila.account }}</td>
                    <td class="text-uppercase">{{ fila.name }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.opening) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.chip) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.difference) }}</td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td colspan="5" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="p-1 text-right">Total saldo inicial:</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(dblTotal) }}</td>
                    <td colspan="2" class="p-1"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
