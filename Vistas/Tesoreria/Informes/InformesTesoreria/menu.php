<?php
/**
 * Informes de Tesorería: cuál se quiere ver. Salen de
 * Modules\Tesoreria\Informe\InformeTesoreria, más el de recaudos por clasificar,
 * que tiene su propia pantalla.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\Informe\InformeTesoreria;

headerAdmin(['seccion' => 'Tesorería › Informes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <p class="nota-ayuda">Escoja un informe. Todos se ven en pantalla con sus totales y se pueden bajar en PDF o en Excel.</p>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php foreach (InformeTesoreria::byGroup(InformeTesoreria::tesoreria()) as $nombre => $informes) { ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2><?= $html($nombre) ?></h2></header>
                <nav class="opciones-tarjeta" aria-label="<?= $html($nombre) ?>">
<?php foreach ($informes as $informe) { ?>
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/informes/tesoreria/<?= $informe->value ?>"><strong><?= $html($informe->ficha()->label) ?></strong><span><?= $html($informe->ficha()->help) ?></span></a>
<?php } ?>
<?php if (in_array(InformeTesoreria::Recaudos, $informes, true)) { ?>
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/informes/recaudos-por-clasificar"><strong>Recaudos por clasificar</strong><span>Las consignaciones sin identificar y con qué documento se identificaron las demás</span></a>
<?php } ?>
                </nav>
            </section>
<?php } ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
