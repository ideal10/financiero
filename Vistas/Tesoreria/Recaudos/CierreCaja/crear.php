<?php
/**
 * Cierre de caja > Crear: el día, lo contado y la observación, con el resumen y
 * lo recaudado ese día. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/cierre_caja.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\CierreCaja\CierreCaja;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$conteos = ['billetes' => 'Billetes', 'monedas' => 'Monedas', 'cheques' => 'Cheques', 'consignaciones' => 'Consignaciones'];
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el día, escriba lo que contó y compárelo con lo recaudado. Cada día se cierra una sola vez. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del cierre</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Qué día se cierra</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" etiqueta="Día del cierre" :maxima="strHoy"></elegir-fecha>
                        <p v-if="intCierre" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">Ese día ya está cerrado: <a :href="urlVer(intCierre)">ver el cierre {{ intCierre }}</a>. Si está mal, anúlelo y haga otro.</p>
                        <p v-if="strErrorDia" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">{{ strErrorDia }}</p>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Cuánto contó</p>
                    <div class="formulario-fila">
<?php foreach ($conteos as $campo => $nombre) { ?>
                        <div class="form-control campo-md">
                            <label class="form-label" for="<?= $campo ?>"><?= $nombre ?></label>
                            <input type="text" id="<?= $campo ?>" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="objConteo.<?= $campo ?>" @input="objConteo.<?= $campo ?> = enMiles($event)">
                        </div>
<?php } ?>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>Observación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="observacion"><span>Observación<span v-if="isConDiferencia" class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strObservacion.length }} / <?= CierreCaja::OBSERVATION_LENGTH ?></span>
                            </label>
                            <textarea id="observacion" class="formulario-textarea" rows="2" maxlength="<?= CierreCaja::OBSERVATION_LENGTH ?>" :placeholder="isConDiferencia ? 'Explique a qué se debe la diferencia' : 'Opcional'" v-model="strObservacion"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Recaudado en caja</dt><dd>${{ $formatNumber(objDia?.cash ?? 0) }}</dd></div>
                        <div><dt>Recaudado en bancos</dt><dd>${{ $formatNumber(objDia?.bank ?? 0) }}</dd></div>
                        <div><dt>Total recaudado</dt><dd>${{ $formatNumber(objDia?.total ?? 0) }}</dd></div>
                        <div><dt>Contado en caja</dt><dd>${{ $formatNumber(contadoCaja) }}</dd></div>
                        <div><dt>Consignaciones</dt><dd>${{ $formatNumber(contadoBancos) }}</dd></div>
                        <div><dt>Total contado</dt><dd>${{ $formatNumber(contadoCaja + contadoBancos) }}</dd></div>
                        <div><dt>Diferencia en caja</dt><dd :class="{ 'text-danger': diferenciaCaja !== 0 }">${{ $formatNumber(diferenciaCaja) }}</dd></div>
                        <div><dt>Diferencia en bancos</dt><dd :class="{ 'text-danger': diferenciaBancos !== 0 }">${{ $formatNumber(diferenciaBancos) }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando" @click="save()">Cerrar el día</button>
                </section>
            </div>
<?php require __DIR__.'/_recaudo.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
