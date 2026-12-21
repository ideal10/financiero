<?php
/**
 * Presupuesto > Modificación a la programación presupuestal > Ver: el
 * encabezado del acto (tipo, estado, Quitar finalizado) y, debajo, los
 * paneles compartidos con Crear (_formulario.php).
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="tipo" value="<?= (int) $data['tipo'] ?>">
    <input type="hidden" ref="acto" value="<?= (int) $data['acto'] ?>">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea" v-if="blnCargado">
            <template v-if="blnPuedeEditar">Puede cambiar los valores, agregar o quitar rubros (botón Guardar), e imprimir el certificado en PDF o Excel.</template>
            <template v-else-if="objActo && objActo.estado != 'S'">El acto está {{ objEstado.nombre.toLowerCase() }}: la modificación solo se puede consultar e imprimir.<template v-if="blnPuedeReabrir"> Para corregirla, use <strong>Quitar finalizado</strong> y escriba el motivo.</template></template>
            <template v-else>Solo puede consultar e imprimir la modificación.</template>
            <template v-if="blnPuedeEditar && lineasPlaneacion"> Se agregaron {{ lineasPlaneacion }} rubros del acto de Planeación que faltaban: guarde para registrarlos.</template>
        </p>
        <estado-formulario v-if="blnPuedeEditar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>
                <span class="panel-formulario__etiqueta">{{ tiposModificacion[strTipo] ?? 'Modificación' }}</span>
                {{ objActo ? objActo.nombre : 'Cargando…' }}
            </h2>
            <span class="d-flex align-items-center gap-2">
                <span v-if="objEstado" :class="['badge', objEstado.clase]">{{ objEstado.nombre }}</span>
                <button v-if="blnPuedeReabrir" type="button" class="btn btn-warning boton-icono" :disabled="blnReabriendo" title="Vuelve el acto a Activo; pide el motivo" @click="quitarFinalizado()"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/></svg><span>Quitar finalizado</span></button>
            </span>
        </header>
        <dl v-if="objActo" class="datos-rubro">
            <div><dt>Fecha</dt><dd>{{ objActo.fecha_formato }}</dd></div>
            <div><dt>Valor del acto para {{ strTipo == 3 ? 'el traslado' : 'la ' + (tiposModificacion[strTipo] ?? '').toLowerCase() }}</dt><dd>${{ $formatNumber(floValorActo) }}</dd></div>
            <div><dt>Acto de Planeación</dt><dd>{{ intActoPlaneacion > 0 ? intActoPlaneacion : 'Ninguno' }}</dd></div>
        </dl>
    </section>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
<?php footerAdmin($data); ?>
