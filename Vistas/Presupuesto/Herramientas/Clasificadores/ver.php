<?php
/**
 * Clasificadores de ingresos y de gastos > Ver: consulta, edición y anulación. Datos y
 * métodos: assets/js/Presupuesto/Herramientas/clasificadores.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Clasificadores presupuestales',
    'listo' => 'objDocumento',
    'numero' => ['nombre' => 'Clasificador', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'modelo' => 'strNumero', 'alEscribir' => 'irA(strNumero)', 'listo' => 'objDocumento || strError'],
    'estado' => ['texto' => 'objDocumento.status_label', 'clase' => 'claseEstado(objDocumento.status)'],
    'datos' => ['Nombre' => 'objDocumento.name', 'Creado' => 'fechaCorta(objDocumento.date)', 'Usuario' => "objDocumento.created_by || '—'", 'Rubros' => 'objDocumento.items.length'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <input type="hidden" id="clasificador" value="<?= htmlspecialchars((string) json_encode($data['clasificador'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
    <div v-if="objDocumento" class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">
            <template v-if="isEditable">Cambie el nombre o los rubros y guarde. A la izquierda están los de <?= $data['clasificador']['rubros'] ?>: un clic los agrega o los quita, y en una cuenta mayor, todos los suyos. Al anularlo deja de salir en <?= $data['clasificador']['reportes'] ?>.</template>
            <template v-else-if="objDocumento.status !== 'S'">El clasificador está anulado: solo se puede consultar.</template>
            <template v-else>Solo puede consultar el clasificador.</template>
        </p>
        <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div v-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php require __DIR__.'/_rubros.php'; ?>
<?php footerAdmin($data); ?>
