<?php
/**
 * Presupuesto > Registro de contratos > Editar: los mismos pasos de Crear,
 * abiertos en Revisar; si está anulado o no hay permiso para guardar, la ficha
 * con sus anexos. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_formulario.js.
 *
 * @var array<string, mixed> $data  id: el del registro
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Registro', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => "'N° ' + intNumero"],
    'estado' => ['texto' => '(estados[strEstado]?.nombre ?? strEstado)', 'clase' => "(estados[strEstado]?.clase ?? 'badge-warning')"],
    'datos' => ['Fecha' => 'fechaDmy(objForm.date)', 'Vigencia' => 'strVigencia', 'CDP' => "objForm.cdp || '—'", 'Contrato' => "objForm.contractNumber || '—'", 'Valor' => "'$' + \$formatNumber(objForm.value)"],
];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['id'], ENT_QUOTES, 'UTF-8') ?>" ref="intId">
<?php
require dirname(__DIR__, 3).'/Templates/identidad.php';
require __DIR__.'/_historial.php';
require __DIR__.'/_ventanas.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p v-if="isEditable" class="nota-ayuda nota-ayuda--en-linea">{{ strAyudaPaso }}</p>
            <p v-else class="nota-ayuda nota-ayuda--en-linea">Solo consulta: {{ strEstado === 'N' ? 'está anulado.' : 'no tiene permiso para editar.' }}</p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
    <template v-if="isCargado && isEditable">
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <template v-else-if="isCargado">
        <div class="page-scroll-body">
            <div class="pantalla-paneles paso-formulario">
<?php
require __DIR__.'/_resumen.php';
require __DIR__.'/_anexos.php';
?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
