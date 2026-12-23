<?php
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Registro', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => "'N° ' + intNumero"],
    'estado' => ['texto' => "(estados[strEstado]?.nombre ?? 'Aprobado')", 'clase' => "(estados[strEstado]?.clase ?? 'badge-success')"],
    'datos' => ['Fecha' => 'fechaDmy(objForm.date)', 'Vigencia' => 'strVigencia', 'CDP' => "objForm.cdp || '—'", 'Valor' => "'$' + \$formatNumber(objForm.value)"],
];
?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['id'], ENT_QUOTES, 'UTF-8') ?>" ref="intId">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
    <template v-if="isCargado">
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
    <p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
