<?php
/**
 * Presupuesto > Modificación a la programación presupuestal > Crear: el tipo
 * de modificación en tarjetas, el acto administrativo y, debajo, los paneles
 * compartidos con Ver (_formulario.php).
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el tipo de modificación y un acto activo de la vigencia con valor para ella; luego agregue sus rubros. Si el acto ya la tiene registrada, se abre para editarla.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de modificación">
        <button v-for="(nombre, codigo) in tiposModificacion" :key="codigo" type="button" role="radio" class="opciones-tarjeta__opcion"
            :class="{ 'opciones-tarjeta__opcion--activa': strTipo == codigo }" :aria-checked="strTipo == codigo" @click="elegirTipoModificacion(codigo)">
            <strong>{{ nombre }}</strong>
            <span>{{ descripcionesModificacion[codigo] }}</span>
        </button>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Acto administrativo</h2>
            <span v-if="strTipo && !isLoading" class="panel-formulario__contador">{{ arrActos.length }} {{ arrActos.length == 1 ? 'acto disponible' : 'actos disponibles' }}</span>
        </header>
        <div v-if="!strTipo" class="panel-formulario__vacio">
            <strong>Elija el tipo de modificación</strong>
            <span>Se listan los actos activos de la vigencia con valor para ella.</span>
        </div>
        <template v-else>
            <div class="panel-formulario__rejilla">
                <div class="form-control" :class="objActo && arrActosPlaneacion.length ? 'campo-doble' : 'campo-ancho'">
                    <label class="form-label">Acto<span class="text-danger">*</span></label>
                    <select v-model.number="intActo" @change="elegirActo()" :disabled="!arrActos.length">
                        <option :value="0">{{ arrActos.length ? 'Seleccione' : 'No hay actos disponibles' }}</option>
                        <option v-for="acto in arrActos" :key="acto.id" :value="acto.id">{{ acto.nombre }}</option>
                    </select>
                </div>
                <div class="form-control" v-if="objActo && arrActosPlaneacion.length">
                    <label class="form-label">Acto de Planeación</label>
                    <select v-model.number="intActoPlaneacion" @change="elegirActoPlaneacion()" :disabled="blnPlaneacionFija">
                        <option :value="0">Ninguno</option>
                        <option v-for="acto in arrActosPlaneacion" :key="acto.id" :value="acto.id">{{ acto.nombre }}</option>
                    </select>
                </div>
            </div>
            <dl v-if="objActo" class="datos-rubro">
                <div><dt>Fecha</dt><dd>{{ objActo.fecha_formato }}</dd></div>
                <div><dt>Valor del acto para {{ strTipo == 3 ? "el traslado" : "la " + tiposModificacion[strTipo].toLowerCase() }}</dt><dd>${{ $formatNumber(floValorActo) }}</dd></div>
            </dl>
        </template>
    </section>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
<?php footerAdmin($data); ?>
