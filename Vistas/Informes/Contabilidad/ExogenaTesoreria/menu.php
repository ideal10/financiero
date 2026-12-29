<?php
/**
 * Informes > Contabilidad > Formatos Exógena Tesorería: un índice.
 *
 * @var array{opciones: array<string, string>} $data
 */
headerAdmin($data);
?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
<?php foreach ($data['opciones'] as $ruta => $nombre) { ?>
            <li onclick="window.location.href='<?= URL ?>/informes/contabilidad/exogena-tesoreria/<?= $ruta ?>'"><?= $nombre ?></li>
<?php } ?>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
