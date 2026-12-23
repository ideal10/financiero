<?php
/**
 * Presupuesto > Modificación a la programación presupuestal > Ver: la
 * ficha (tipo, estado, valor), el acto con Quitar finalizado y, debajo, los
 * paneles compartidos con Crear (_formulario.php).
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'objActo',
    'estado' => ['texto' => 'objEstado.nombre', 'clase' => 'objEstado.clase'],
    'datos' => ['Tipo' => "(tiposModificacion[strTipo] ?? 'Modificación')", 'Fecha' => 'objActo.fecha_formato', 'Valor del acto' => "'$' + \$formatNumber(floValorActo)"],
];
?>
    <input type="hidden" ref="tipo" value="<?= (int) $data['tipo'] ?>">
    <input type="hidden" ref="acto" value="<?= (int) $data['acto'] ?>">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea" v-if="blnCargado">
            <template v-if="blnPuedeEditar">Puede cambiar los valores, agregar o quitar rubros (botón Guardar), e imprimir el certificado en PDF o Excel.</template>
            <template v-else-if="objActo && objActo.estado != 'S'">El acto está {{ objEstado.nombre.toLowerCase() }}: la modificación solo se puede consultar e imprimir.<template v-if="blnPuedeReabrir"> Para corregirla, use <strong>Quitar finalizado</strong> y escriba el motivo.</template></template>
            <template v-else>Solo puede consultar e imprimir la modificación.</template>
            <template v-if="blnPuedeEditar && lineasPlaneacion"> Rubros de Planeación por registrar: {{ lineasPlaneacion }}. Guarde para que queden en la modificación.</template>
        </p>
        <estado-formulario v-if="blnPuedeEditar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>

<div class="page-scroll-body">
<div class="pantalla-paneles">
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ objActo ? objActo.nombre : 'Cargando…' }}</h2>
            <button v-if="blnPuedeReabrir" type="button" class="btn btn-warning boton-icono" :disabled="blnReabriendo" title="Vuelve el acto a Activo; pide el motivo" @click="quitarFinalizado()"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/></svg><span>Quitar finalizado</span></button>
        </header>
    </section>
<?php require __DIR__.'/_planeacion.php'; ?>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
</div>
<?php footerAdmin($data); ?>
