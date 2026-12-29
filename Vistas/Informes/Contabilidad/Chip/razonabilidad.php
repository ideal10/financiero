<?php
/**
 * CHIP > Razonabilidad del saldo. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_razonabilidad.js.
 */
headerAdmin(['seccion' => true] + $data);
require __DIR__.'/_periodo.php';
?>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} cuentas · {{ intRevisar }} por revisar · Doble clic en una cuenta de seis dígitos abre su auxiliar.</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Cuenta</th>
                    <th style="width: 1%">Saldo final</th>
                    <th>Estado del saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.account" :class="{ 'fw-bold': !fila.isDetail, 'bg-yellow': fila.needsReview, 'cursor-pointer': fila.isDetail }" @dblclick="abrirAuxiliar(fila)">
                    <td class="text-nowrap">{{ fila.account }}</td>
                    <td class="text-uppercase">{{ fila.name }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.closing) }}</td>
                    <td><span v-if="fila.needsReview" class="badge badge-warning">Revisar saldo o naturaleza de la cuenta</span></td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td colspan="4" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
