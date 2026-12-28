<?php
/**
 * El periodo de un informe, dentro de su .formulario-fila: los más usados y las
 * dos fechas. Lo maneja el mixin tablaInforme() de assets/js/Tesoreria/tabla_informe.js.
 */
?>
            <div class="form-control campo-lg">
                <span class="form-label">Periodo:</span>
                <div class="segmentado" role="radiogroup" aria-label="Periodo">
                    <button v-for="periodo in arrPeriodos" :key="periodo.nombre" type="button" role="radio" :aria-checked="String(esPeriodo(periodo))"
                        :class="{ 'segmentado--activo': esPeriodo(periodo) }" @click="elegirPeriodo(periodo)">{{ periodo.nombre }}</button>
                </div>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="fechaInicial">Fecha inicial <span class="text-danger">*</span>:</label>
                <input type="date" id="fechaInicial" v-model="objFiltros.fecha_inicial" :max="objFiltros.fecha_final">
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="fechaFinal">Fecha final <span class="text-danger">*</span>:</label>
                <input type="date" id="fechaFinal" v-model="objFiltros.fecha_final" :min="objFiltros.fecha_inicial">
            </div>
