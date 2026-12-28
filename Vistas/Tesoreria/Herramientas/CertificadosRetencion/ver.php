<?php
/**
 * Certificados de retención > Ver: lo que se certificó, como se guardó. Datos y
 * métodos: assets/js/Tesoreria/Herramientas/certificados_retencion.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Certificado';
$campoValor = 'total';
$seccion = 'Tesorería › Herramientas';
$datosPropios = [
    'Tercero' => 'conNombre(objDocumento.identification, objDocumento.third_party_name)',
    'Tipo' => 'objDocumento.type_label',
    'Periodo' => "fechaCorta(objDocumento.from) + ' al ' + fechaCorta(objDocumento.until)",
];
require dirname(__DIR__, 2).'/_documento/identidad.php';
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.status === 'S' ? 'El PDF imprime siempre lo que se certificó ese día. No se edita: si está mal, anúlelo y genere otro.' : 'Solo consulta: está anulado y su PDF sale con la marca de anulado.' }}</p>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="isDesactualizado" class="nota-ayuda nota-ayuda--alerta" role="alert">Las retenciones de ese periodo ya no son las que se certificaron: se registraron, cambiaron o anularon documentos después.<template v-if="objDocumento.status === 'S'"> Si hay que corregirlo, anule este certificado y genere otro.</template></p>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del certificado</h2></header>
                    <dl class="datos-rubro">
                        <div><dt>Año gravable</dt><dd>{{ objDocumento.fiscal_year }}</dd></div>
                        <div><dt>Retenciones</dt><dd>{{ objDocumento.is_single_retention ? 'Solo una' : 'Todas las del tipo' }}</dd></div>
                        <div><dt>Ciudad</dt><dd>{{ objDocumento.city || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Expedido por</dt><dd>{{ objDocumento.user || '—' }}</dd></div>
                    </dl>
                </section>
<?php require __DIR__.'/_retenciones.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
