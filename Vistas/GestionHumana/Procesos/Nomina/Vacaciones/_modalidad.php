<?php
/**
 * Cómo se dan las vacaciones y de cuántos años de trabajo son, con su norma, en Crear y en Ver.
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
        <label class="form-label" for="periodos">¿De cuántos años de trabajo son? <span class="text-danger fw-bolder">*</span></label>
        <select id="periodos" v-model="selectPeriodos">
            <option value="1">Un año (lo normal)</option>
            <option value="2">Dos años acumulados</option>
            <option v-if="!isCompensada" value="0">Son el resto de unas que se interrumpieron</option>
        </select>
    </div>
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
<p v-if="intDiasCalendario > 0" class="m-0 ms-2">
    En Preliquidación › Otros pagos se pagan <strong>{{ intDiasCalendario }}</strong> días de vacaciones, con domingos y festivos<span v-if="selectPeriodos != '0'">,
    <strong>{{ selectPeriodos == '2' ? 30 : 15 }}</strong> días de prima de vacaciones y la bonificación de recreación{{ selectPeriodos == '2' ? ' dos veces' : '' }}.</span><span v-else>. La prima y la recreación no se pagan otra vez.</span><span v-if="isCompensada"> No quitan días de sueldo.</span>
</p>
