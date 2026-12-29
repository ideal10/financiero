<?php
/**
 * Informes > Contabilidad > Informes Contraloría Departamental: el índice, con
 * el orden y los nombres que tenía.
 */
headerAdmin($data);
$opciones = [
    'f01-agr' => 'FORMATO_ANIO_MES_F01_AGR ADMINISTRACION CENTRAL Y REGALIAS',
    'anexo-6' => 'FORMATO_ANIO_MES_F01_AGR_ANEXO6_BALANCEPRUEBA',
    'f03-cuentas-bancarias' => 'F03_AGR - CUENTAS BANCARIAS',
];
?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
<?php foreach ($opciones as $ruta => $nombre) { ?>
            <li onclick="window.location.href='<?= URL ?>/informes/contabilidad/informes-contraloria/<?= $ruta ?>'"><?= $nombre ?></li>
<?php } ?>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
