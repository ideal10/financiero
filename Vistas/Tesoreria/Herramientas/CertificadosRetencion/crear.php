<?php
/**
 * Certificados de retención > Crear: a quién, qué y de cuándo se certifica; al
 * lado el resumen, y abajo lo que saldría. Datos y métodos:
 * assets/js/Tesoreria/Herramientas/certificados_retencion.js.
 *
 * @var array<string, mixed> $data  retenciones: las que se pueden certificar solas
 */
use Modules\Tesoreria\CertificadoRetencion\TipoRetencion;

headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el tercero y las retenciones se consultan solas. Al generar el PDF, el certificado queda guardado con su número en Buscar. El Excel lleva la consulta y no guarda nada.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Qué se certifica</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>A quién</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="campo-ancho" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Qué retenciones</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <span class="form-label">Tipo<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Tipo de retención">
<?php foreach (TipoRetencion::options() as $valor => $nombre) { ?>
                                <button type="button" role="radio" :aria-checked="strTipo === '<?= $valor ?>'" :class="{ 'segmentado--activo': strTipo === '<?= $valor ?>' }" @click="strTipo = '<?= $valor ?>'"><?= $nombre ?></button>
<?php } ?>
                            </div>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="retencion">Retención</label>
                            <select id="retencion" v-model="strRetencion">
                                <option value="">Todas las del tipo</option>
<?php foreach ($data['retenciones'] as $retencion) { ?>
                                <option v-if="strTipo === '<?= $html($retencion['type']) ?>'" value="<?= $retencion['id'] ?>"><?= $html($retencion['code'].' - '.$retencion['name']) ?></option>
<?php } ?>
                            </select>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>De qué fechas</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <span class="form-label">Año gravable</span>
                            <div class="segmentado" role="group" aria-label="Año gravable">
                                <button v-for="anio in arrAnios" :key="anio" type="button" :aria-pressed="isAnio(anio)" :class="{ 'segmentado--activo': isAnio(anio) }" @click="elegirAnio(anio)">{{ anio }}</button>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="desde">Fecha inicial<span class="text-danger">*</span></label>
                            <input type="date" id="desde" v-model="strDesde" :max="strHoy">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="hasta">Fecha final<span class="text-danger">*</span></label>
                            <input type="date" id="hasta" v-model="strHasta" :max="strHoy">
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ objTercero ? conNombre(objTercero.document, objTercero.name) : '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Periodo</dt><dd>{{ fechaCorta(strDesde) }} al {{ fechaCorta(strHasta) }}</dd></div>
                        <div><dt>Documentos</dt><dd>{{ objRetenciones?.documents.length ?? 0 }}</dd></div>
                        <div><dt>Total retenido</dt><dd>${{ $formatNumber(objRetenciones?.total ?? 0) }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para generar el certificado">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorConsulta" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorConsulta }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando" @click="save()">Generar el certificado y su PDF</button>
                </section>
            </div>
            <p v-if="intIgual" class="nota-ayuda nota-ayuda--alerta" role="alert">Esto ya se certificó: <a :href="urlVer(intIgual)">abra el certificado {{ intIgual }}</a> para imprimirlo otra vez. Si las retenciones cambiaron, anúlelo y genere otro.</p>
            <p v-else-if="arrAnteriores.length" class="nota-ayuda" role="status">Este tercero ya tiene certificados vigentes de este tipo que incluyen parte de estas fechas:
                <template v-for="(anterior, indice) in arrAnteriores" :key="anterior.number">{{ indice ? ', ' : ' ' }}<a :href="urlVer(anterior.number)">{{ anterior.number }}</a> ({{ fechaCorta(anterior.from) }} al {{ fechaCorta(anterior.until) }})</template>.
            </p>
<?php require __DIR__.'/_retenciones.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
