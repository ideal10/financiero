<?php
/*
 * El formulario del acto administrativo que comparten Crear y Ver (campos en
 * objActo, documento en objArchivo, mensajes en objErrores; ver formularioMixin
 * en assets/js/Presupuesto/Procesos/ActoAdministrativo/acto_administrativo_comun.js),
 * con los estilos de "Pantallas en paneles" de css/style.css: el tipo de
 * acuerdo arriba, los datos y la descripción a la izquierda y los valores y
 * el documento a la derecha. Ver pone en el encabezado del primer panel sus
 * datos propios ($encabezadoVer: id con anterior y siguiente, vigencia y
 * estado), y los campos se deshabilitan con soloLectura cuando el acto no se
 * puede editar.
 */
$erroresDe = fn (string $campo): string => '<ul v-if="objErrores.'.$campo.'" class="lista-errores"><li v-for="(mensaje, i) in objErrores.'.$campo.'" :key="i">{{ mensaje }}</li></ul>';
$valor = fn (string $campo, string $etiqueta): string => <<<HTML
                    <label class="valores-acto__fila">
                        <span>{$etiqueta}</span>
                        <span class="valores-acto__campo"><span>$</span><input type="text" v-model="objActo.{$campo}" inputmode="decimal" placeholder="0.00" :disabled="soloLectura" @input="escribirValor('{$campo}')" @blur="formatearValor('{$campo}')" @focus="\$event.target.select()"></span>
                    </label>
                    {$erroresDe($campo)}
HTML;
?>
    <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de acuerdo">
        <button v-for="(tipo, codigo) in tiposAcuerdo" :key="codigo" type="button" role="radio" class="opciones-tarjeta__opcion"
            :class="{ 'opciones-tarjeta__opcion--activa': objActo.agreement_type == codigo }" :aria-checked="objActo.agreement_type == codigo"
            :disabled="soloLectura" @click="elegirTipoAcuerdo(codigo)">
            <strong>{{ tipo.nombre }}</strong>
            <span>{{ tipo.descripcion }}</span>
        </button>
        <div v-if="objActo.agreement_type && !tiposAcuerdo[objActo.agreement_type]" class="opciones-tarjeta__opcion opciones-tarjeta__opcion--activa">
            <strong>{{ objActo.agreement_type }}</strong>
            <span>Tipo de acuerdo guardado por la pantalla anterior</span>
        </div>
    </div>
    <?= $erroresDe('agreement_type') ?>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Datos del acto</h2>
<?= $encabezadoVer ?? '' ?>
            </header>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label">Fecha<span class="text-danger">*</span></label>
                    <input type="date" class="text-center" v-model="objActo.date" :disabled="soloLectura">
                    <?= $erroresDe('date') ?>
                </div>
                <div class="form-control">
                    <label class="form-label">Número<span class="text-danger">*</span></label>
                    <input type="text" class="text-center" v-model="objActo.number" inputmode="numeric" maxlength="5" placeholder="Ej. 12" :disabled="soloLectura">
                    <?= $erroresDe('number') ?>
                </div>
                <div class="form-control">
                    <span class="form-label">Tipo de acto<span class="text-danger">*</span></span>
                    <div class="segmentado" role="radiogroup" aria-label="Tipo de acto">
                        <button v-for="(nombre, codigo) in tiposActo" :key="codigo" type="button" role="radio" :title="nombre"
                            :class="{ 'segmentado--activo': objActo.act_type == String(codigo) }" :aria-checked="objActo.act_type == String(codigo)"
                            :disabled="soloLectura" @click="objActo.act_type = String(codigo)">{{ nombre.replace('Por ', '') }}</button>
                    </div>
                    <?= $erroresDe('act_type') ?>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label d-flex">Descripción<span class="text-danger">*</span>
                        <span class="formulario-contador" :class="{ 'formulario-contador--excedido': objActo.description.length > largoDescripcion }">{{ objActo.description.length }} / {{ largoDescripcion }}</span>
                    </label>
                    <textarea class="formulario-textarea" v-model="objActo.description" rows="5" placeholder="Descripción u objeto del acto" :disabled="soloLectura"></textarea>
                    <?= $erroresDe('description') ?>
                </div>
            </div>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Valores</h2>
                <span class="panel-formulario__etiqueta">{{ objActo.agreement_type == 'I' ? 'Presupuesto inicial' : 'Modificación' }}</span>
            </header>
            <div class="valores-acto">
                <template v-if="objActo.agreement_type == 'I'">
<?= $valor('initial', 'Inicial') ?>
                </template>
                <template v-else>
<?= $valor('addition', 'Adición') ?>
<?= $valor('reduction', 'Reducción') ?>
<?= $valor('transfer', 'Traslado') ?>
                    <div class="valores-acto__total">
                        <span>Total del acto</span>
                        <strong>${{ $formatNumber(totalValores) }}</strong>
                    </div>
                </template>
            </div>

            <header class="panel-formulario__encabezado">
                <h2>Documento</h2>
                <a v-if="objGuardado && objGuardado.fileUrl" :href="objGuardado.fileUrl" target="_blank" rel="noopener" class="panel-formulario__etiqueta">Ver el documento actual</a>
                <span v-else-if="objGuardado" class="panel-formulario__etiqueta">Sin documento</span>
            </header>
            <label class="archivo-adjunto" :class="{ 'archivo-adjunto--elegido': objArchivo, 'archivo-adjunto--bloqueado': soloLectura }">
                <input type="file" ref="archivo" :accept="extensiones" :disabled="soloLectura" @change="elegirArchivo($event)">
                <template v-if="objArchivo">
                    <strong class="archivo-adjunto__nombre" :title="objArchivo.name">{{ objArchivo.name }}</strong>
                    <span>{{ tamanoArchivo }} · clic para cambiarlo</span>
                </template>
                <template v-else>
                    <strong>{{ objGuardado && objGuardado.file ? 'Reemplazar el documento' : 'Adjuntar el documento' }}</strong>
                    <span>Opcional · {{ extensiones.replaceAll('.', '').replaceAll(',', ', ').toUpperCase() }}</span>
                </template>
            </label>
            <button v-if="objArchivo && !soloLectura" type="button" class="btn btn-danger btn-sm archivo-adjunto__quitar" @click="quitarArchivo()">Quitar el documento elegido</button>
            <?= $erroresDe('file') ?>
        </section>
    </div>
