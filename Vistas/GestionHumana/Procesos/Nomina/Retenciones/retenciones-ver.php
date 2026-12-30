<?php
/**
 * Retención en la fuente > Ver: el número con sus vecinos, el estado y los
 * empleados (_empleados.php), que se editan mientras no se haya liquidado.
 *
 * @var array{editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Retención', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'texto' => 'intId'],
    'estado' => ['texto' => 'objEstado.texto', 'clase' => 'objEstado.clase'],
    'datos' => ['Preliquidación' => "objRetencion.novedad_id + ' - ' + objRetencion.descripcion"] + ($data['editable'] ? [] : ['Fecha' => 'dmy(strFecha)']) + ['Liquidación' => "Number(objRetencion.id_nom) || 'Sin liquidar'"],
];
require dirname(__DIR__, 4).'/Templates/identidad.php';
?>
    <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
        <p class="nota-ayuda nota-ayuda--en-linea">Se puede cambiar hasta que se liquide. En "Ver" están la cuenta de cada empleado y sus deducciones.</p>
        <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
        <p class="nota-ayuda nota-ayuda--en-linea">Solo se puede consultar. En "Ver" está la cuenta de cada empleado.</p>
<?php } ?>
    </div>
<?php if ($data['editable']) { ?>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
            <input type="date" id="fecha" v-model="strFecha">
        </div>
    </div>
<?php } ?>
<?php
require __DIR__.'/_empleados.php';
footerAdmin($data);
?>
