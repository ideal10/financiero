<?php
/**
 * Cambio de banco: a qué documento se le va a cambiar. Los tipos salen de
 * Modules\Tesoreria\CambioBanco\TipoDocumento.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\CambioBanco\DocumentoBanco;
use Modules\Tesoreria\CambioBanco\TipoDocumento;

headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$grupos = [
    'Pagos: sale plata del banco' => array_filter(TipoDocumento::cases(), static fn (TipoDocumento $tipo): bool => $tipo->ficha()->isPayment),
    'Recaudos: entra plata al banco' => array_filter(TipoDocumento::cases(), static fn (TipoDocumento $tipo): bool => ! $tipo->ficha()->isPayment),
];
?>
    <p class="nota-ayuda">Sirve para corregir la cuenta bancaria de un documento ya guardado, sin anularlo: cambia el documento y su comprobante contable. Cada documento se puede cambiar hasta <?= DocumentoBanco::MAX_CHANGES ?> veces.</p>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php foreach ($grupos as $nombre => $tipos) { ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2><?= $nombre ?></h2></header>
                <nav class="opciones-tarjeta" aria-label="<?= $nombre ?>">
<?php foreach ($tipos as $tipo) { ?>
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/cambio-banco/<?= $tipo->value ?>/buscar"><strong><?= $html($tipo->ficha()->plural) ?></strong><span><?= $html($tipo->ficha()->help) ?></span></a>
<?php } ?>
                </nav>
            </section>
<?php } ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Consulta</h2></header>
                <nav class="opciones-tarjeta" aria-label="Consulta">
                    <a class="opciones-tarjeta__opcion" href="<?= URL ?>/tesoreria/cambio-banco/historial"><strong>Historial de cambios</strong><span>Todos los cambios de banco: quién, cuándo, de qué cuenta a cuál y por qué</span></a>
                </nav>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
