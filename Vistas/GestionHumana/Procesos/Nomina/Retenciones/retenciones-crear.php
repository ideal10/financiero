<?php
/**
 * Retención en la fuente > Crear. Los empleados están en _empleados.php, compartido con Ver.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Escoja la preliquidación. En "Ver" están la cuenta de cada empleado y sus deducciones. Si el mes tiene varios pagos, liquide primero los otros.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
            <input type="date" id="fecha" v-model="strFecha">
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="novedad">Preliquidación<span class="text-danger">*</span></label>
            <select id="novedad" v-model="intNovedad" :disabled="isLoading" @change="calcular()">
                <option :value="0">Seleccione</option>
                <option v-for="novedad in arrNovedades" :key="novedad.id" :value="Number(novedad.id)">{{ novedad.id }} - {{ novedad.nombre }} {{ novedad.vigencia }} - {{ novedad.descripcion }}</option>
            </select>
        </div>
    </div>
<?php
require __DIR__.'/_empleados.php';
footerAdmin($data);
?>
