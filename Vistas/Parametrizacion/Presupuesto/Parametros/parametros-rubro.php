<?php
/**
 * Parametrización > Presupuesto > Parámetros: si los proyectos se manejan
 * hasta la meta y qué partes lleva el código de cada clase de rubro, con un
 * ejemplo de cómo queda. Sin permiso para guardar, solo se consulta. Datos y
 * métodos: assets/js/Parametrizacion/Presupuesto/parametros_rubro.js.
 */
use Modules\Presupuesto\ParametrosRubro\ParametrosRubro;

headerAdmin($data);
$ayudas = [
    'ingreso' => 'Cómo se escribe un rubro de ingresos.',
    'funcionamiento' => 'Cómo se escribe un rubro de funcionamiento, deuda u operación comercial.',
    'inversion' => 'Cómo se escribe el rubro de un proyecto de inversión.',
];
?>
    <template v-if="objForm">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Active las partes que lleva el código de cada rubro. ' : '' ?>El cambio se ve en las pantallas y los reportes que muestran o buscan rubros; no modifica lo ya guardado.</p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="page-scroll-body"><div class="pantalla-paneles">
            <section class="panel-formulario">
                <div class="panel-formulario__encabezado">
                    <h2>Manejo de los proyectos de inversión</h2>
<?php if ($data['editable']) { ?>
                    <div class="segmentado" role="group" aria-label="Hasta dónde se manejan los proyectos">
                        <button type="button" :class="{ 'segmentado--activo': !objForm.usa_meta }" :aria-pressed="String(!objForm.usa_meta)" @click="objForm.usa_meta = false">Hasta el indicador</button>
                        <button type="button" :class="{ 'segmentado--activo': objForm.usa_meta }" :aria-pressed="String(objForm.usa_meta)" @click="objForm.usa_meta = true">Hasta la meta</button>
                    </div>
<?php } else { ?>
                    <span class="panel-formulario__etiqueta">{{ objForm.usa_meta ? 'Hasta la meta' : 'Hasta el indicador' }}</span>
<?php } ?>
                </div>
                <p class="nota-ayuda">Hasta la meta, cada meta de un proyecto es un rubro distinto con su propio saldo. No conviene cambiarlo con la vigencia en marcha.</p>
            </section>
<?php foreach (ParametrosRubro::CLASES as $clase => $titulo) { ?>
            <section class="panel-formulario">
                <div class="panel-formulario__encabezado">
                    <h2><?= $titulo ?></h2>
                    <span class="panel-formulario__etiqueta" title="Ejemplo de cómo queda el código">{{ ejemplo('<?= $clase ?>') || 'Sin partes' }}</span>
                </div>
                <p class="nota-ayuda"><?= $ayudas[$clase] ?></p>
<?php if ($data['editable']) { ?>
                <div class="panel-formulario__rejilla"><div class="contrato-marcas campo-ancho">
<?php foreach (ParametrosRubro::PARTES[$clase] as $parte => $nombre) {
    $id = "rubro-{$clase}-{$parte}";
    $campo = "objForm.clases.{$clase}.{$parte}";
    $bloqueo = match (true) {
        $clase === 'inversion' && $parte === 'meta' => '!objForm.usa_meta',
        $clase === 'inversion' && $parte === 'subprograma' => '!objForm.clases.inversion.indicador',
        default => '',
    };
    ?>
                    <label class="contrato-marca" for="<?= $id ?>"><span class="form-switch"<?= $bloqueo !== '' ? " :class=\"{ 'form-switch--bloqueado': {$bloqueo} }\"" : '' ?>><input type="checkbox" id="<?= $id ?>" v-model="<?= $campo ?>"<?= $bloqueo !== '' ? " :disabled=\"{$bloqueo}\"" : '' ?>><span></span></span><?= $nombre ?></label>
<?php } ?>
                </div></div>
<?php if ($clase === 'inversion') { ?>
                <p v-if="!objForm.usa_meta" class="nota-ayuda">La meta no se muestra mientras los proyectos se manejen hasta el indicador.</p>
<?php } ?>
<?php } else { ?>
                <dl class="datos-rubro">
<?php foreach (ParametrosRubro::PARTES[$clase] as $parte => $nombre) { ?>
                    <div><dt><?= $nombre ?></dt><dd>{{ objForm.clases.<?= $clase ?>.<?= $parte ?> ? 'Sí' : 'No' }}</dd></div>
<?php } ?>
                </dl>
<?php } ?>
            </section>
<?php } ?>
        </div></div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php footerAdmin($data); ?>
