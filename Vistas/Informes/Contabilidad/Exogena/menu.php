<?php
/**
 * Informes > Contabilidad > Información Exógena: el índice, en el orden en que
 * se configura.
 *
 * @var array{puede_cargar: bool} $data
 */
headerAdmin($data);
$opciones = [
    'carga' => 'Carga de información base',
    'formatos/buscar' => 'Crear formatos', // a route, not a file (@storage-path)
    'conceptos/buscar' => 'Crear conceptos',
    'columnas/buscar' => 'Crear columnas calculadas',
    'configurar-conceptos/buscar' => 'Configurar conceptos creados',
    'configurar-formatos/buscar' => 'Configurar formatos creados',
    'generar' => 'Generar exógena',
];
if (! $data['puede_cargar']) {
    unset($opciones['carga']);
}
?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
<?php foreach ($opciones as $ruta => $nombre) { ?>
            <li onclick="window.location.href='<?= URL ?>/informes/contabilidad/informacion-exogena/<?= $ruta ?>'"><?= $nombre ?></li>
<?php } ?>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
