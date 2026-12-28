<?php
/**
 * Notificación de embargo > Ver: se puede cambiar mientras esté activa. Datos y
 * métodos: assets/js/Tesoreria/Herramientas/notificaciones_embargo.js.
 *
 * @var array<string, mixed> $data  consecutivo, editable y puede_reactivar, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Tesorería › Herramientas',
    'listo' => 'objDocumento',
    'numero' => ['nombre' => 'Notificación', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'modelo' => 'strNumero', 'alEscribir' => 'irA(strNumero)'],
    'estado' => ['texto' => 'objDocumento.status_label', 'clase' => 'claseEstado(objDocumento.status)'],
    'datos' => [
        'Notificado' => 'fechaCorta(objDocumento.date)',
        'Tercero' => 'conNombre(objDocumento.third_party, objDocumento.third_party_name)',
        'Valor' => 'textoValor(objDocumento.limit)',
    ],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
$textoGuardar = 'Guardar los cambios';
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Mientras esté activa avisa al obligar y al pagar a este tercero. Cuando el juzgado ordene levantar el embargo, use Levantar.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status === 'S' ? '. Mientras esté activa avisa al obligar y al pagar a este tercero.' : ': el embargo está levantado y ya no avisa al obligar ni al pagar.' }}</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section v-if="objDocumento.status_reason" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>{{ objDocumento.status === 'S' ? 'Por qué se reactivó' : 'Por qué se levantó' }}</h2>
<?php if ($data['puede_reactivar']) { ?>
                        <button type="button" class="btn btn-white btn-sm" :disabled="isLoading" @click="cambiarEstado()">Reactivar el embargo</button>
<?php } ?>
                    </header>
                    <dl class="datos-rubro">
                        <div><dt>Fecha</dt><dd>{{ fechaCorta(objDocumento.status_date.slice(0, 10)) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Causa</dt><dd>{{ objDocumento.status_reason }}</dd></div>
                    </dl>
                </section>
<?php if ($data['puede_reactivar']) { ?>
                <p v-else class="nota-ayuda">Se levantó en la pantalla anterior, que no pedía la causa. <button type="button" class="btn btn-white btn-sm" :disabled="isLoading" @click="cambiarEstado()">Reactivar el embargo</button></p>
<?php } ?>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Datos del embargo</h2>
                        <a v-if="objDocumento.is_file_found" class="btn btn-white btn-sm" target="_blank" rel="noopener" :href="urlArchivo(objDocumento.number)">Ver el PDF del oficio</a>
                        <span v-else class="badge badge-warning">{{ objDocumento.has_file ? 'El PDF no se encuentra' : 'Sin PDF' }}</span>
                    </header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Lo ordena</dt><dd>{{ objDocumento.entity || '—' }}</dd></div>
                        <div><dt>Oficio</dt><dd>{{ objDocumento.office || '—' }}</dd></div>
                        <div><dt>Proceso</dt><dd>{{ objDocumento.process || '—' }}</dd></div>
                        <div><dt>Registrado por</dt><dd>{{ objDocumento.user || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Observación</dt><dd>{{ objDocumento.concept }}</dd></div>
                    </dl>
                </section>
<?php }
require __DIR__.'/_tercero.php';
?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
