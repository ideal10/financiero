<?php
/**
 * El formulario de Crear y Editar en pasos, con el resumen de lo que falta para
 * guardar y las cuentas del concepto escogido. Datos y métodos:
 * assets/js/Tesoreria/Recursos/codigos_notas_bancarias.js.
 */
use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaForm;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del código</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>¿Qué hace el banco?<b class="text-danger">*</b></p>
                    <div class="opciones-tarjeta" role="group" aria-label="¿Qué hace el banco?">
                        <button v-for="[valor, titulo, texto] in [['G', 'Lo cobra', 'Gasto: comisiones, IVA, gravamen. Sale de la cuenta bancaria.'], ['I', 'Lo abona', 'Ingreso: intereses, reintegros. Entra a la cuenta bancaria.']]" :key="valor" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': objForm.tipo === valor }" :aria-pressed="String(objForm.tipo === valor)" :disabled="objCodigo.used && objForm.tipo !== valor" @click="objForm.tipo = valor"><strong>{{ titulo }}</strong><span>{{ texto }}</span></button>
                    </div>
                    <p v-if="objCodigo.used" class="celda-secundaria">Ya está en notas bancarias: no puede cambiar de gasto a ingreso ni al revés.</p>

                    <p class="panel-formulario__paso"><span>2</span>Cómo se llama y con qué se contabiliza</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="<?= CodigoNotaForm::NAME_LENGTH ?>" placeholder="Por ejemplo: intereses SGP educación" autocomplete="off">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="vigencia">Rige desde el año<span class="text-danger">*</span></label>
                            <select id="vigencia" v-model="objForm.vigencia">
                                <option v-for="anio in arrVigencias" :key="anio" :value="anio">{{ anio }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto contable<span class="text-danger">*</span></label>
                            <select id="concepto" v-model="objLinea.concepto">
                                <option value="">Seleccione</option>
                                <option v-if="objLinea.concepto && !arrConceptos.some((concepto) => concepto.code === objLinea.concepto)" :value="objLinea.concepto">{{ objLinea.concepto }} - (ya no existe)</option>
                                <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                            </select>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>Presupuesto</p>
                    <p v-if="objForm.tipo === ''" class="panel-formulario__vacio">Escoja primero si el banco lo cobra o lo abona.</p>
                    <p v-else-if="objForm.tipo === 'G'" class="nota-ayuda">Un gasto del banco no lleva rubro: la nota solo lo contabiliza.</p>
                    <template v-else>
                        <div class="opciones-tarjeta" role="group" aria-label="¿Entra al presupuesto?">
                            <button v-for="[valor, titulo, texto] in [['S', 'Entra al presupuesto', 'El dinero es de la entidad: la nota lo suma al recaudo del rubro.'], ['N', 'No entra', 'El dinero es de terceros: la nota solo lo contabiliza.']]" :key="valor" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': objForm.presupuesto === valor }" :aria-pressed="String(objForm.presupuesto === valor)" @click="objForm.presupuesto = valor"><strong>{{ titulo }}</strong><span>{{ texto }}</span></button>
                        </div>
                        <template v-if="objForm.presupuesto === 'S'">
                            <div class="panel-formulario__rejilla mt-2">
<?php require dirname(__DIR__, 2).'/Ingresos/_rubro_tarjeta.php'; ?>
                            </div>
                            <footer class="panel-formulario__pie">
                                <span>
                                    <button type="button" class="btn btn-white me-1" title="Abre Creación de rubros en otra pestaña, sin perder lo que lleva aquí; luego búsquelo de nuevo" @click="crearRubro()">Crear rubro</button>
                                    <button v-if="objLinea.cuenta.code" type="button" class="btn btn-white" title="Quitar el rubro elegido" @click="quitarRubro()">Quitar rubro</button>
                                </span>
                            </footer>
                        </template>
                    </template>
                </section>

                <div class="pantalla-paneles">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objForm.nombre.toUpperCase() || '—' }}</dd></div>
                            <div><dt>Código</dt><dd>{{ strCodigo || strSiguiente || 'No quedan' }}</dd></div>
                            <div><dt>Tipo</dt><dd>{{ { G: 'Gasto', I: 'Ingreso' }[objForm.tipo] || '—' }}</dd></div>
                            <div><dt>Rige desde</dt><dd>{{ objForm.vigencia }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Rubro de ingresos</dt><dd>{{ llevaRubro ? conNombre(objLinea.cuenta) || '—' : 'No lleva' }}</dd></div>
                            <div v-if="llevaRubro && objLinea.fuente.code" class="datos-rubro__completo"><dt>Fuente</dt><dd>{{ conNombre(objLinea.fuente) }}</dd></div>
                        </dl>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || !hayCambios" @click="save()">{{ strCodigo ? 'Guardar cambios' : 'Guardar código' }}</button>
                    </section>
                    <conceptos-contables :conceptos="conceptosElegidos" :tipos="['GB']" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="recargarConceptos()"></conceptos-contables>
                </div>
            </div>
