<?php
/**
 * Normas de nómina > Ver: una norma y por qué se aplica. Solo se consulta: la
 * escribe Ideal 10 en ideal-10.com.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Norma', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <p class="nota-ayuda">Solo puede consultar la norma: Ideal 10 la mantiene para todas las entidades.</p>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>{{ objConcepto?.titulo }}</h2>
                        <a class="btn btn-sm btn-primary text-nowrap" :href="objGuardado.enlace" target="_blank" rel="noopener noreferrer" title="Abre la página oficial en otra pestaña">Leer la norma</a>
                    </header>
                    <dl class="datos-rubro">
                        <div><dt>Norma</dt><dd>{{ objGuardado.norma }}</dd></div>
                        <div><dt>Artículo</dt><dd>{{ objGuardado.articulo }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ objGuardado.vigencia ?? 'Rige siempre' }}</dd></div>
                    </dl>
                    <p>{{ objGuardado.dice }}</p>
                    <p class="nota-ayuda">{{ objConcepto?.porque }}</p>
                </section>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
