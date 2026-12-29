<?php
/**
 * La tabla de los balances de la Contraloría. Quien la incluye dice de dónde
 * salen las filas y los totales ($filas, $totales), si al doble clic abre el
 * auxiliar ($conAuxiliar), si lleva la columna Corriente ($conCorriente) y qué
 * dice vacía ($vacio, una expresión de Vue).
 *
 * @var string $filas
 * @var string $totales
 * @var bool $conAuxiliar
 * @var bool $conCorriente
 * @var string $vacio
 */
$columnas = $conCorriente ? 7 : 6;
?>
<div class="table-responsive">
    <table class="table fw-normal<?= $conAuxiliar ? ' table-hover' : '' ?>">
        <thead>
            <tr class="text-center">
                <th style="width: 1%">Código</th>
                <th>Cuenta</th>
                <th style="width: 13%">Saldo anterior</th>
                <th style="width: 13%">Débito</th>
                <th style="width: 13%">Crédito</th>
                <th style="width: 13%">Saldo final</th>
<?php if ($conCorriente) { ?>
                <th style="width: 1%">Clasificación</th>
<?php } ?>
            </tr>
        </thead>
        <tbody>
            <tr v-if="!<?= $filas ?>.length">
                <td colspan="<?= $columnas ?>" class="text-center">{{ <?= $vacio ?> }}</td>
            </tr>
            <tr v-for="fila in <?= $filas ?>" :key="fila.codigo" :class="{ 'fw-bold': !fila.detalle }"<?php if ($conAuxiliar) { ?> class="cursor-pointer" tabindex="0" title="Doble clic para abrir el auxiliar de la cuenta" @dblclick="abrirAuxiliar(fila)" @keyup.enter="abrirAuxiliar(fila)"<?php } ?>>
                <td>{{ fila.codigo }}</td>
                <td>{{ fila.nombre }}</td>
                <td class="text-right text-nowrap">{{ fila.saldo_anterior }}</td>
                <td class="text-right text-nowrap">{{ fila.debitos }}</td>
                <td class="text-right text-nowrap">{{ fila.creditos }}</td>
                <td class="text-right text-nowrap">{{ fila.saldo_final }}</td>
<?php if ($conCorriente) { ?>
                <td class="text-nowrap">{{ fila.corriente }}</td>
<?php } ?>
            </tr>
        </tbody>
        <tfoot v-if="<?= $filas ?>.length" class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td colspan="2" class="p-1 text-right">Totales:</td>
                <td class="p-1 text-right text-nowrap">{{ <?= $totales ?>.saldo_anterior }}</td>
                <td class="p-1 text-right text-nowrap">{{ <?= $totales ?>.debitos }}</td>
                <td class="p-1 text-right text-nowrap">{{ <?= $totales ?>.creditos }}</td>
                <td class="p-1 text-right text-nowrap">{{ <?= $totales ?>.saldo_final }}</td>
<?php if ($conCorriente) { ?>
                <td></td>
<?php } ?>
            </tr>
        </tfoot>
    </table>
</div>
