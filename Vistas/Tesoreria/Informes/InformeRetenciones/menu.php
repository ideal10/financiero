<?php
/**
 * Informes de Retenciones: el general o el detallado, y las otras dos opciones
 * donde se trabaja con lo retenido.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\Informe\InformeTesoreria;

headerAdmin(['seccion' => 'Tesorería › Informes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <p class="nota-ayuda">Lo que la entidad retuvo a sus beneficiarios. Escoja un informe; se ve en pantalla y se puede bajar en PDF o en Excel.</p>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Informes</h2></header>
                <nav class="opciones-tarjeta" aria-label="Informes">
<?php foreach (InformeTesoreria::retenciones() as $informe) { ?>
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/informes/retenciones/<?= $informe->value ?>"><strong><?= $html($informe->ficha()->label) ?></strong><span><?= $html($informe->ficha()->help) ?></span></a>
<?php } ?>
                </nav>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Relacionados</h2></header>
                <nav class="opciones-tarjeta" aria-label="Relacionados">
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/herramientas/declaracion-retenciones/por-documento"><strong>Declaración de retenciones</strong><span>Lo que hay que declarar o girar a otras entidades, y lo que ya se pagó</span></a>
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/herramientas/certificados-retencion/crear"><strong>Certificados de retención</strong><span>El certificado de lo retenido a un beneficiario</span></a>
                </nav>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
