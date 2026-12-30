<?php
/**
 * Cómo se dan las vacaciones y cuántos periodos se pagan, con su norma, en Crear y en Ver.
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
    <div class="form-control w-25">
        <label class="form-label" for="periodos">Periodos que se pagan <span class="text-danger fw-bolder">*</span>:</label>
        <select id="periodos" v-model="selectPeriodos">
            <option value="1">Uno</option>
            <option value="2">Dos</option>
            <option v-if="!isCompensada" value="0">Días que faltaban de unas interrumpidas</option>
        </select>
    </div>
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
<p v-if="intDiasCalendario > 0" class="m-0 ms-2">Se pagan <strong>{{ intDiasCalendario }}</strong> días calendario, con domingos y festivos, en Preliquidación › Otros pagos.<span v-if="isCompensada"> No quitan días de sueldo.</span></p>
