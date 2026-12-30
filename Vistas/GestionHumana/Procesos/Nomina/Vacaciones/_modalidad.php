<?php
/**
 * Cómo se dan las vacaciones, con su norma, y lo que se va a pagar por ellas, en Crear y en Ver.
 * Datos y métodos: assets/js/GestionHumana/Procesos/Nomina/vacaciones.js.
 */
?>
<div class="d-flex align-items-center">
    <div class="form-control w-25">
        <label class="form-label" for="modalidad">Modalidad <span class="text-danger fw-bolder">*</span>:</label>
        <select id="modalidad" v-model="selectModalidad" @change="cambiarModalidad()">
            <option v-for="(nombre, valor) in objModalidades" :key="valor" :value="valor">{{ nombre }}</option>
        </select>
    </div>
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
<p v-if="intDiasCalendario > 0" class="m-0 ms-2">
    En Preliquidación › Otros pagos se pagan <strong>{{ intDiasCalendario }}</strong> días de vacaciones, con domingos y festivos<template v-if="intAnios > 0">,
    <strong>{{ intAnios * 15 }}</strong> días de prima de vacaciones y {{ intAnios == 2 ? 'dos bonificaciones' : 'la bonificación' }} de recreación, por {{ intAnios == 2 ? 'dos años' : 'un año' }} de trabajo.</template><template v-else>. Por ser tan pocos, se toman como el resto de unas interrumpidas: la prima y la recreación no se pagan otra vez.</template><span v-if="isCompensada"> No quitan días de sueldo.</span>
</p>
