<?php
/**
 * Los pasos, el resumen, los gastos, los anexos y el comprobante que quedaría: lo
 * usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 * @var bool $isNueva  al editar no se cambia la obligación
 */
use Modules\Tesoreria\LegalizacionComision\AnexosLegalizacion;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComision;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la legalización</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>La comisión que se legaliza</p>
                    <div class="panel-formulario__rejilla">
<?php if ($isNueva) { ?>
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objObligacion }" role="button" tabindex="0" @click="abrirObligaciones()" @keyup.enter="abrirObligaciones()">
                            <span class="selector-catalogo__etiqueta">Obligación<span class="text-danger">*</span></span>
                            <span v-if="objObligacion" class="selector-catalogo__valor" :title="objObligacion.purpose"><strong>{{ objObligacion.number }}</strong>{{ objObligacion.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar las comisiones por legalizar</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="obligacion">O escriba el número</label>
                            <input type="text" id="obligacion" inputmode="numeric" autocomplete="off" v-model="strObligacion" @change="buscarObligacion()">
                        </div>
<?php } else { ?>
                        <div class="selector-catalogo selector-catalogo--ancho selector-catalogo--elegido selector-catalogo--bloqueado" title="Para legalizar otra obligación, anule esta y cree una nueva">
                            <span class="selector-catalogo__etiqueta">Obligación</span>
                            <span class="selector-catalogo__valor"><strong>{{ objObligacion?.number }}</strong>{{ objObligacion?.purpose }}</span>
                        </div>
<?php } ?>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Cuándo y por qué</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" :minima="objObligacion?.date" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="detalle"><span>Detalle<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strDetalle.length }} / <?= LegalizacionComision::DETAIL_LENGTH ?></span>
                            </label>
                            <textarea id="detalle" class="formulario-textarea" rows="2" maxlength="<?= LegalizacionComision::DETAIL_LENGTH ?>" placeholder="Sale en el comprobante contable y en el PDF" v-model="strDetalle"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Beneficiario</dt><dd>{{ objObligacion ? conNombre(objObligacion.third_party, objObligacion.third_party_name) : '—' }}</dd></div>
                        <div><dt>Se le pagó</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.net) : '—' }}</dd></div>
                        <div><dt>Ya devolvió</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.refunded) : '—' }}</dd></div>
                        <div><dt>Por legalizar</dt><dd>{{ objObligacion ? '$' + $formatNumber(objObligacion.balance) : '—' }}</dd></div>
                        <div><dt>Gastos</dt><dd :class="{ 'text-danger': isExcedida }">${{ $formatNumber(total) }}</dd></div>
                        <div><dt>{{ isExcedida ? 'Se pasa por' : 'Le queda por devolver' }}</dt><dd :class="{ 'text-danger': isExcedida }">{{ objObligacion ? '$' + $formatNumber(Math.abs(saldo)) : '—' }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Gastos de la comisión <span class="panel-formulario__contador">{{ arrGastos.length }}</span></h2>
                </header>
                <div class="formulario-fila">
                    <selector-tercero class="campo-xl" etiqueta="A quién se le pagó" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                    <div class="selector-catalogo campo-xl" :class="{ 'selector-catalogo--elegido': objConcepto }" role="button" tabindex="0" @click="abrirConceptos()" @keyup.enter="abrirConceptos()">
                        <span class="selector-catalogo__etiqueta">Concepto<span class="text-danger">*</span></span>
                        <span v-if="objConcepto" class="selector-catalogo__valor" :title="objConcepto.name"><strong>{{ objConcepto.code }}</strong>{{ objConcepto.name }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el concepto</span>
                    </div>
                    <div class="form-control campo-md">
                        <label class="form-label" for="valor">Valor<span class="text-danger">*</span></label>
                        <input type="text" id="valor" ref="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarGasto()">
                    </div>
                    <div class="form-control campo-accion">
                        <button type="button" class="btn btn-primary" @click="agregarGasto()">{{ intGasto === null ? 'Agregar' : 'Cambiar' }}</button>
                    </div>
                    <div v-if="intGasto !== null" class="form-control campo-accion">
                        <button type="button" class="btn btn-white" @click="limpiarGasto()">Cancelar</button>
                    </div>
                </div>
                <p v-if="!arrGastos.length" class="panel-formulario__vacio">Agregue cada gasto: a quién se le pagó, el concepto y el valor.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Tercero</th>
                                <th>Concepto</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(gasto, index) in arrGastos" :key="index" :class="{ 'fila-seleccionada': index === intGasto }">
                                <td>{{ conNombre(gasto.third_party, gasto.third_party_name) }}</td>
                                <td>{{ conNombre(gasto.concept, gasto.concept_name) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(gasto.value) }}</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary" :aria-label="'Cambiar ' + gasto.concept_name" @click="editarGasto(index)">Cambiar</button>
                                    <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + gasto.concept_name" title="Quitar" @click="quitarGasto(index)">X</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Anexos <span class="panel-formulario__contador">{{ arrAnexos.length }}</span></h2>
                    <span class="panel-formulario__etiqueta">Opcional: facturas, informe y demás soportes</span>
                </header>
                <label class="archivo-adjunto">
                    <input type="file" ref="archivos" accept=".pdf" multiple @change="elegirArchivos($event)">
                    <strong>Agregar anexos</strong>
                    <span>PDF · uno o varios, de hasta <?= intdiv(AnexosLegalizacion::MAX_BYTES, 1024 * 1024) ?> MB cada uno</span>
                </label>
                <div v-if="arrAnexos.length" class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Nombre del documento</th>
                                <th>Archivo</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(anexo, index) in arrAnexos" :key="anexo.clave">
                                <td>
                                    <template v-if="anexo.id">{{ anexo.nombre }}</template>
                                    <input v-else type="text" class="w-100" maxlength="<?= AnexosLegalizacion::NAME_LENGTH ?>" :aria-label="'Nombre de ' + anexo.archivo.name" v-model="anexo.nombre">
                                </td>
                                <td>
                                    <template v-if="anexo.archivo">{{ anexo.archivo.name }}</template>
                                    <a v-else-if="anexo.url" :href="anexo.url" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Abrir</a>
                                    <template v-else>No se encuentra</template>
                                </td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + anexo.nombre" title="Quitar" @click="arrAnexos.splice(index, 1)">X</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

<?php require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
