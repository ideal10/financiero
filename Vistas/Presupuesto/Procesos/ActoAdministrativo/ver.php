<?php headerAdmin($data); ?>
<div class="pantalla-paneles">
    <input type="hidden" ref="id" value="<?= (int) $data['id'] ?>">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea" v-if="objGuardado">
            <template v-if="blnPuedeEditar">Puede modificar todos los campos y reemplazar el documento (botón Guardar).</template>
            <template v-else-if="objGuardado.status == 'N'">El acto está anulado: solo se puede consultar e imprimir.</template>
            <template v-else>Solo puede consultar e imprimir el acto.</template>
            <template v-if="objAnulacion && objAnulacion.posible"> También puede anularlo con el botón Anular.</template>
            <template v-else-if="objAnulacion && objGuardado.status != 'N'"> No se puede anular: {{ objAnulacion.motivo }}</template>
        </p>
        <estado-formulario v-if="blnPuedeEditar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div v-if="objLiquidacion" class="finalizar-acto finalizar-acto--lista">
        <div>
            <strong>Liquida el presupuesto inicial de {{ objLiquidacion.vigencia }}, que está finalizado</strong>
            <span class="celda-secundaria">Mientras esté finalizado, el acto no se puede editar ni anular y las capturas de la vigencia no se pueden cambiar.</span>
        </div>
        <button v-if="objLiquidacion.puede_quitar" type="button" class="btn btn-white ms-auto" :disabled="blnGuardando" @click="quitarFinalizado()">Quitar el finalizado</button>
        <span v-else class="celda-secundaria ms-auto">Para quitarlo necesita permiso de escritura en Captura de presupuesto inicial.</span>
    </div>
<?php ob_start(); ?>
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!intAnterior" title="Acto anterior" @click="irA(intAnterior)">&lt;</button>
                        <span class="encabezado-acto__id">Id {{ intId }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!intSiguiente" title="Acto siguiente" @click="irA(intSiguiente)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta" v-if="objGuardado">Vigencia {{ objGuardado.fiscalYear }}</span>
                    <span v-if="objEstado" :class="['badge', objEstado.clase]">{{ objEstado.nombre }}</span>
                </div>
<?php $encabezadoVer = ob_get_clean(); ?>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
<?php footerAdmin($data); ?>
