<?php headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data); ?>
<?php
/**
 * Los tres informes de la declaración de retenciones. Comparten los filtros: al
 * pasar de uno a otro se conservan. Las tablas llegan armadas del servidor
 * (Modules\Tesoreria\Informe\TablaInforme).
 */
$json = static fn (mixed $value): string => htmlspecialchars((string) json_encode($value, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" id="datos-informe" data-informe="<?= $json($data['informe']) ?>" data-informes="<?= $json($data['informes']) ?>" data-conceptos="<?= $json($data['conceptos']) ?>">
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-lg">
                <span class="form-label">Informe:</span>
                <div class="segmentado" role="radiogroup" aria-label="Informe">
                    <button v-for="(nombre, clave) in objInformes" :key="clave" type="button" role="radio" :aria-checked="String(strInforme === clave)"
                        :class="{ 'segmentado--activo': strInforme === clave }" @click="elegirInforme(clave)">{{ nombre }}</button>
                </div>
            </div>
<?php require BASE_URL.'/Vistas/Tesoreria/_documento/periodo_informe.php'; ?>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-sm">
                <label class="form-label" for="destino">Destino:</label>
                <select id="destino" v-model="objFiltros.destino" @change="alCambiarLista()">
                    <option value="">Todos</option>
                    <?php foreach ($data['destinos'] as $clave => $nombre) { ?>
                    <option value="<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="clase">Clase:</label>
                <select id="clase" v-model="objFiltros.clase" @change="alCambiarLista()">
                    <option value="">Todas</option>
                    <?php foreach ($data['clases'] as $clave => $nombre) { ?>
                    <option value="<?= htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php } ?>
                </select>
            </div>
            <multiselect class="campo-xl" tag="conceptos" title="Retenciones, ingresos y descuentos" :placeholder="'Todos (' + arrOpciones.length + ')'" all="true" search="true"
                :values="['key']" :showup="['key']" :options="arrOpciones" v-model="arrConceptos">
                <template v-slot="{options}">
                    <multiselect-option v-for="concepto in options" :key="concepto.key" :checked="concepto.is_checked" :tag="'conceptos' + concepto.key" :data="concepto">{{ concepto.label }}</multiselect-option>
                </template>
            </multiselect>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" @click="generar()" :disabled="isLoading">Generar</button>
            </div>
        </div>
    </div>
<?php require BASE_URL.'/Vistas/Tesoreria/_documento/borde_filtros.php'; ?>
    <h2 class="titulos m-0">{{ objInformes[strInforme] }}<span v-if="objGenerado">: {{ textoResumen }}</span></h2>
    <p v-if="isCambiado" class="nota-ayuda" role="status">Cambió los filtros. Oprima Generar para actualizar el informe.</p>
    <details v-if="arrAvisos.length" class="nota-ayuda">
        <summary class="cursor-pointer">{{ arrAvisos.length === 1 ? 'Hay un concepto que no se pudo incluir' : 'Hay ' + arrAvisos.length + ' conceptos que no se pudieron incluir' }}. Ver el detalle.</summary>
        <div v-for="aviso in arrAvisos" :key="aviso">{{ aviso }}</div>
    </details>
<?php require BASE_URL.'/Vistas/Tesoreria/_documento/tabla_informe.php'; ?>
<?php footerAdmin($data); ?>
