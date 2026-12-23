<?php
/**
 * El aviso de que se modificó la parametrización de un ingreso de esta
 * liquidación mientras el formulario estaba abierto. Va antes de
 * page-scroll-body, para que siempre se vea.
 */
?>
    <div v-if="arrParametrosCambiados.length" class="nota-ayuda nota-ayuda--alerta" role="alert">
        <strong>Cambió la parametrización de lo que está liquidando.</strong> Actualícela para seguir: lo demás que ha escrito se conserva.
        <div v-for="cambio in arrParametrosCambiados" :key="cambio.code">Ingreso {{ cambio.code }} {{ cambio.name }}: {{ cambio.detalle }}.</div>
        <button type="button" class="btn btn-sm btn-primary" @click="actualizarParametros()">Actualizar parámetros</button>
    </div>
