<?php
/**
 * Clasificadores presupuestales: el menú. Cada grupo es un panel y cada
 * pantalla una tarjeta que la abre.
 *
 * @var array<string, mixed> $data
 */
$herramientas = URL.'/presupuesto/herramientas/';
$grupos = [
    'Clasificadores de la entidad' => [
        ['Clasificadores de gastos', 'Agrupe rubros de gastos con un nombre propio', $herramientas.'clasificadores-gastos/buscar'],
        ['Clasificadores de ingresos', 'Agrupe rubros de ingresos con un nombre propio', $herramientas.'clasificadores-ingresos/buscar'],
    ],
    'Cuentas para uso de la entidad' => ! $data['puede_elegir_cuentas'] ? [] : [
        ['Cuentas de gastos', 'Marque las que usa cada dependencia y sus auxiliares', $herramientas.'seleccion-cuentas-gastos/buscar'],
        ['Cuentas de ingresos', 'Marque las que usa cada dependencia y sus auxiliares', $herramientas.'seleccion-cuentas-ingresos/buscar'],
    ],
    'Catálogos de consulta' => [
        ['Bienes transportables', 'Secciones 0 a 4 del clasificador', $herramientas.'bienes-transportables/buscar'],
        ['Servicios', 'Secciones 5 a 9 del clasificador', $herramientas.'servicios/buscar'],
    ],
];
headerAdmin(['seccion' => 'Presupuesto › Herramientas'] + $data);
?>
<div class="page-scroll-body">
    <nav class="pantalla-paneles" aria-label="Clasificadores presupuestales">
<?php foreach (array_filter($grupos) as $grupo => $opciones) { ?>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado"><h2><?= $grupo ?></h2></header>
            <div class="opciones-tarjeta">
<?php foreach ($opciones as [$nombre, $detalle, $url]) { ?>
                <a class="opciones-tarjeta__opcion" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"><strong><?= $nombre ?></strong><span><?= $detalle ?></span></a>
<?php } ?>
            </div>
        </section>
<?php } ?>
    </nav>
</div>
<?php footerAdmin($data); ?>
