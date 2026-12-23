<?php
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'objGuardado',
    'numero' => ['nombre' => 'Acto', 'ir' => 'irA', 'anterior' => 'intAnterior', 'siguiente' => 'intSiguiente', 'texto' => "'Id ' + intId"],
    'estado' => ['texto' => 'objEstado.nombre', 'clase' => 'objEstado.clase'],
    'datos' => [
        'Número del acto' => 'objGuardado.number',
        'Fecha' => "objGuardado.date.split('-').reverse().join('/')",
        'Vigencia' => 'objGuardado.fiscalYear',
        'Valor' => "'$' + \$formatNumber(objGuardado.agreementType == 'I' ? objGuardado.initial : objGuardado.addition + objGuardado.reduction + objGuardado.transfer)",
    ],
];
?>
    <input type="hidden" ref="id" value="<?= (int) $data['id'] ?>">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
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
<div class="page-scroll-body">
<div class="pantalla-paneles">
    <div v-if="objLiquidacion" class="finalizar-acto finalizar-acto--lista">
        <div>
            <strong>Liquida el presupuesto inicial de {{ objLiquidacion.vigencia }}, que está finalizado</strong>
            <span class="celda-secundaria">Mientras esté finalizado, el acto no se puede editar ni anular y las capturas de la vigencia no se pueden cambiar.</span>
        </div>
        <button v-if="objLiquidacion.puede_quitar" type="button" class="btn btn-white ms-auto" :disabled="blnGuardando" @click="quitarFinalizado()">Quitar el finalizado</button>
        <span v-else class="celda-secundaria ms-auto">Para quitarlo necesita permiso de escritura en Captura de presupuesto inicial.</span>
    </div>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
</div>
<?php footerAdmin($data); ?>
