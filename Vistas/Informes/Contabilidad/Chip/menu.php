<?php
/**
 * Informes > Contabilidad > Saldos y movimientos CHIP: el índice de sus
 * pantallas, en el orden en que se usan.
 */
headerAdmin($data);
$opciones = [
    'importar-cuentas' => 'Importar Cuentas CGN',
    'validar-cuentas' => 'Validar Cuentas CGN',
    'importar-saldos' => 'Importar Saldos Trimestre Anterior',
    'validar-saldos' => 'Validar saldos Finales vs Saldos Iniciales',
    'razonabilidad' => 'Razonabilidad del Saldo',
    'saldos-movimientos' => 'CGN2005_001_SALDOS_Y_MOVIMIENTOS',
    'variaciones-trimestrales' => 'CGN2016_01_VARIACIONES_TRIMESTRALES_SIGNIFICATIVAS',
    'reciprocas' => 'CGN2005_002_OPERACIONES_RECIPROCAS_AUTOMATIVAS',
    'reciprocas-acumuladas' => 'CGN2005_002_OPERACIONES_RECIPROCAS_ACUMULAS',
    'entidades-reciprocas' => 'Código Único Entidad Recíproca',
    'cuentas-reciprocas' => 'Marcar cuentas entidad recíproca',
];
?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
<?php foreach ($opciones as $ruta => $nombre) { ?>
            <li onclick="window.location.href='<?= URL ?>/informes/contabilidad/saldos-movimientos-chip/<?= $ruta ?>'"><?= $nombre ?></li>
<?php } ?>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
