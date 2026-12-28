<?php
/**
 * Información Exógena > Carga de información base: la plantilla con los tres
 * catálogos y su cargue. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_carga.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda">Carga de una vez los formatos, los conceptos y las columnas. Los catálogos quedan como el archivo: lo que no esté en él se elimina, salvo lo que ya está configurado, que no puede faltar.</p>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Cargar la plantilla</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Descargue la plantilla con lo que hay hoy</p>
                    <div><a class="btn btn-md btn-white" href="<?= URL ?>/informes/contabilidad/informacion-exogena/carga/plantilla">Descargar plantilla</a></div>
                    <p class="panel-formulario__paso"><span>2</span>Agregue, cambie o quite filas, y suba el archivo</p>
                    <label class="archivo-adjunto position-relative" :class="{ 'archivo-adjunto--elegido': objArchivo }">
                        <input type="file" ref="archivo" accept=".xls,.xlsx" @change="elegirArchivo($event)">
                        <strong class="archivo-adjunto__nombre">{{ objArchivo ? objArchivo.name : 'Elegir la plantilla diligenciada' }}</strong>
                        <span>{{ objArchivo ? 'Clic para cambiarla' : 'Archivo de Excel' }}</span>
                    </label>
                    <footer class="panel-formulario__pie">
                        <button type="button" class="btn btn-primary" :disabled="isLoading || !objArchivo" @click="cargar()">Cargar archivo</button>
                    </footer>
                    <p v-if="strError" class="nota-ayuda nota-ayuda--alerta" role="alert"><strong>No se cargó nada.</strong> {{ strError }}</p>
                    <p v-if="objCambios" class="nota-ayuda" role="status"><strong>Archivo cargado.</strong> Agregados: {{ objCambios.added }} · Renombrados: {{ objCambios.updated }} · Eliminados: {{ objCambios.removed }}</p>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Qué lleva cada hoja</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Formatos</dt><dd>El código del formato y su nombre.</dd></div>
                        <div class="datos-rubro__completo"><dt>Conceptos</dt><dd>El formato, el código del concepto y su nombre. El formato debe estar en la hoja Formatos.</dd></div>
                        <div class="datos-rubro__completo"><dt>Columnas</dt><dd>El tipo (1 fija, 2 calculada) y el nombre. Las fijas son 13 y van en el orden de la plantilla: el informe las llena por su posición.</dd></div>
                        <div class="datos-rubro__completo"><dt>Códigos con cero a la izquierda</dt><dd>Escríbalos como texto, por ejemplo 01.</dd></div>
                    </dl>
                </section>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
