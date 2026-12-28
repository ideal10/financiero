<?php
/**
 * Un informe de Tesorería, de retenciones o de ICA. Todos usan esta pantalla: la ficha
 * (Modules\Tesoreria\Informe\FichaInforme) dice cuáles filtros van en cada uno.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\Informe\InformeTesoreria;

headerAdmin(['seccion' => 'Tesorería › Informes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$json = static fn (mixed $valor): string => htmlspecialchars((string) json_encode($valor, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
$informe = $data['informe'];
$ficha = $informe->ficha();
$inicial = [
    'informe' => $informe->value,
    'url' => URL.$data['direccion'],
    'corte' => $ficha->isAtDate,
    'anual' => $ficha->isYearly,
    'estado' => (string) array_key_first($ficha->statuses),
    'solo' => $ficha->isOnlyDefault,
    'tercero' => $data['tercero'],
];
$lista = static function (string $id, string $nombre, array $opciones, string $todos = '') use ($html): void { ?>
            <div class="form-control campo-md">
                <label class="form-label" for="<?= $id ?>"><?= $html($nombre) ?>:</label>
                <select id="<?= $id ?>" v-model="objFiltros.<?= $id ?>">
<?php if ($todos !== '') { ?>
                    <option value=""><?= $html($todos) ?></option>
<?php } ?>
<?php foreach ($opciones as $clave => $opcion) { ?>
                    <option value="<?= $html((string) $clave) ?>"><?= $html($opcion) ?></option>
<?php } ?>
                </select>
            </div>
<?php };
?>
    <input type="hidden" id="datos-informe" data-inicial="<?= $json($inicial) ?>" data-cuentas="<?= $json($data['cuentas']) ?>">
<?php if ($ficha->hasAccount) {
    $cuentaQuitable = true;
    require BASE_URL.'/Vistas/Tesoreria/_documento/modal_cuentas.php';
} ?>
    <p class="nota-ayuda"><?= $html($ficha->help) ?>. <?= $html($ficha->datesHelp) ?></p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
<?php if (count($data['informes']) > 1) { ?>
            <div class="form-control campo-lg">
                <label class="form-label" for="informe">Informe:</label>
                <select id="informe" :value="strInforme" @change="cambiarInforme($event.target.value)">
<?php foreach (InformeTesoreria::byGroup($data['informes']) as $grupo => $informes) { ?>
                    <optgroup label="<?= $html($grupo) ?>">
<?php foreach ($informes as $opcion) { ?>
                        <option value="<?= $opcion->value ?>"><?= $html($opcion->ficha()->label) ?></option>
<?php } ?>
                    </optgroup>
<?php } ?>
                </select>
            </div>
<?php } ?>
<?php if ($ficha->isAtDate) { ?>
            <div class="form-control campo-sm">
                <label class="form-label" for="fechaFinal">Fecha de corte <span class="text-danger">*</span>:</label>
                <input type="date" id="fechaFinal" v-model="objFiltros.fecha_final">
            </div>
<?php } else {
    require BASE_URL.'/Vistas/Tesoreria/_documento/periodo_informe.php';
} ?>
        </div>
        <div class="formulario-fila">
<?php
if ($ficha->types !== []) {
    $lista('tipo', $ficha->typeLabel, $ficha->types, 'Todos');
}
if ($ficha->statuses !== []) {
    $lista('estado', 'Estado', $ficha->statuses);
}
if ($ficha->conceptLabel !== '') {
    $lista('concepto', $ficha->conceptLabel, $data['conceptos'], 'Todos');
}
?>
<?php if ($ficha->hasThirdParty) { ?>
            <selector-tercero class="campo-lg" quitable :documento="objFiltros.tercero" :nombre="strTercero" :url="urlTerceros" @elegir="elegirTercero" @quitar="elegirTercero(null)"></selector-tercero>
<?php } ?>
<?php if ($ficha->hasAccount) { ?>
            <div class="selector-catalogo campo-lg" :class="{ 'selector-catalogo--elegido': objFiltros.cuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                <span class="selector-catalogo__etiqueta">Cuenta bancaria</span>
                <span v-if="objFiltros.cuenta" class="selector-catalogo__valor"><strong>{{ objFiltros.cuenta }}</strong>{{ objCuenta?.holder_name }}</span>
                <span v-else class="selector-catalogo__vacio">Todas. Clic para escoger una</span>
            </div>
<?php } ?>
            <div class="form-control campo-lg">
                <label class="form-label" for="texto">Buscar:</label>
                <input type="search" id="texto" v-model.trim="objFiltros.texto" placeholder="<?= $html($ficha->textLabel) ?>" @keyup.enter="generar()">
            </div>
<?php if ($ficha->only !== '') { ?>
            <div class="form-control campo-md">
                <span class="form-label">Mostrar:</span>
                <label class="d-flex align-items-center gap-1" for="solo"><input type="checkbox" id="solo" v-model="isSolo"> <?= $html($ficha->only) ?></label>
            </div>
<?php } ?>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" @click="generar()" :disabled="isLoading">Generar</button>
            </div>
        </div>
    </div>
<?php require BASE_URL.'/Vistas/Tesoreria/_documento/borde_filtros.php'; ?>
    <h2 class="titulos m-0"><?= $html($ficha->title) ?><span v-if="objGenerado">: {{ textoResumen }}</span></h2>
    <p v-if="isCambiado" class="nota-ayuda" role="status">Cambió los filtros. Oprima Generar para actualizar el informe.</p>
<?php require BASE_URL.'/Vistas/Tesoreria/_documento/tabla_informe.php'; ?>
<?php footerAdmin($data); ?>
