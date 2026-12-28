<?php
/**
 * El proyecto en cuatro pasos (datos, recursos, actividades y revisar): el
 * indicador arriba, un solo paso a la vista y abajo los totales con los botones.
 * Lo usan Crear y Ver cuando se puede cambiar. Datos y métodos:
 * assets/js/Planeacion/Procesos/banco_proyectos.js.
 *
 * @var string $textoGuardar  el botón del último paso
 */
?>
    <nav aria-label="Pasos del proyecto">
        <ol class="pasos-proceso pasos-proceso--en-linea">
            <li v-for="paso in pasos" :key="paso.numero">
                <button type="button" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.hecho, 'pasos-proceso__paso--actual': paso.numero === intPaso }" :aria-current="paso.numero === intPaso ? 'step' : null" @click="irPaso(paso.numero)">
                    <span class="pasos-proceso__numero" aria-hidden="true">{{ paso.hecho && paso.numero !== intPaso ? '✓' : paso.numero }}</span>
                    <span class="pasos-proceso__texto"><strong>{{ paso.nombre }}</strong><span class="pasos-proceso__resumen">{{ paso.resumen }}</span></span>
                </button>
            </li>
        </ol>
    </nav>
    <div class="page-scroll-body" ref="cuerpo">
        <div v-if="strErrorServidor" class="paso-formulario"><p class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorServidor }}</p></div>

        <div v-show="intPaso === 1" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Cuál es el proyecto?</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="objeto">Nombre del proyecto<span class="text-danger">*</span></label>
                        <textarea id="objeto" class="formulario-textarea" rows="2" v-model="strObjeto"></textarea>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="bpin">Código BPIN<span class="text-danger">*</span></label>
                        <input type="text" id="bpin" autocomplete="off" placeholder="13 caracteres o más" v-model.trim="strBpin" :disabled="bloqueoBpin !== ''" :title="bloqueoBpin">
                    </div>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="responsable">Responsable<span class="text-danger">*</span></label>
                        <select id="responsable" v-model="strResponsable">
                            <option value="">Seleccione</option>
                            <option v-for="area in arrAreas" :key="area.code" :value="area.code">{{ area.name }}</option>
                        </select>
                    </div>
                    <elegir-fecha v-model="strFecha" etiqueta="Fecha de registro" @change="leerDependencias()"></elegir-fecha>
                    <div class="form-control campo-ancho">
                        <span class="form-label">Estado del proyecto<span class="text-danger">*</span></span>
                        <div class="segmentado" role="radiogroup" aria-label="Estado del proyecto">
                            <button v-for="opcion in arrViabilidades" :key="opcion.code" type="button" role="radio" :aria-checked="strViabilidad === opcion.code" :class="{ 'segmentado--activo': strViabilidad === opcion.code }" @click="strViabilidad = opcion.code">{{ opcion.name }}</button>
                        </div>
                    </div>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿A qué programa y dependencia pertenece?</h2></header>
                <p v-if="recursos.length" class="nota-ayuda">Si cambia el plan o el programa, se quitan las fuentes y las actividades: son de las metas del programa.</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="plan">Plan de desarrollo<span class="text-danger">*</span></label>
                        <select id="plan" :value="intPlan" @change="cambiarPlan($event)">
                            <option :value="0">Seleccione</option>
                            <option v-for="plan in arrPlanes" :key="plan.id" :value="plan.id">{{ plan.nombre }} ({{ plan.desde }} - {{ plan.hasta }})</option>
                        </select>
                    </div>
                    <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objPrograma, 'selector-catalogo--bloqueado': !intPlan }" role="button" tabindex="0" @click="abrirProgramas()" @keyup.enter="abrirProgramas()">
                        <span class="selector-catalogo__etiqueta">Programa<span class="text-danger">*</span></span>
                        <span v-if="objPrograma" class="selector-catalogo__valor"><strong>{{ objPrograma.codigo }}</strong>{{ objPrograma.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">{{ intPlan ? 'Clic para elegir; el sector y el subprograma salen de él' : 'Elija primero el plan de desarrollo' }}</span>
                    </div>
                    <dl v-if="objPrograma" class="datos-rubro campo-ancho">
                        <div><dt>Sector</dt><dd>{{ codigoNombre(objPrograma.sector, objPrograma.nombre_sector) }}</dd></div>
                        <div><dt>Subprograma</dt><dd>{{ codigoNombre(objPrograma.subprograma, objPrograma.nombre_subprograma) }}</dd></div>
                    </dl>
                    <div class="form-control">
                        <label class="form-label" for="seccion">Sección presupuestal<span class="text-danger">*</span></label>
                        <select id="seccion" v-model="strSeccion" :disabled="bloqueoBpin !== ''" :title="bloqueoBpin" @change="cambiarSeccion()">
                            <option value="">Seleccione</option>
                            <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="dependencia">Dependencia<span class="text-danger">*</span></label>
                        <select id="dependencia" v-model="strDependencia" :disabled="!strSeccion || bloqueoBpin !== ''" :title="bloqueoBpin">
                            <option value="">{{ strSeccion ? 'Seleccione' : 'Elija primero la sección' }}</option>
                            <option v-for="dependencia in arrDependencias" :key="dependencia.code" :value="dependencia.code">{{ dependencia.code }} - {{ dependencia.name }}</option>
                        </select>
                    </div>
                    <p v-if="bloqueoBpin" class="celda-secundaria campo-ancho m-0">{{ bloqueoBpin }}</p>
                    <p v-if="avisoDependencia" class="nota-ayuda nota-ayuda--alerta campo-ancho">{{ avisoDependencia }}</p>
                </div>
            </section>
        </div>

        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_recursos.php'; ?>
        </div>

        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <section v-for="indicador in indicadoresUsados" :key="indicador.codigo" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>¿Qué se va a hacer? <span class="panel-formulario__contador">{{ indicador.actividades.length }}</span></h2>
                    <span class="panel-formulario__contador">{{ dinero(totalDe(recursosDe(indicador))) }}</span>
                </header>
                <p class="m-0">Indicador <strong>{{ indicador.codigo }}</strong> {{ indicador.nombre }}</p>
                <p v-if="!indicador.actividades.length" class="panel-formulario__vacio">Sin actividades. Al solicitar recursos habrá que escribirlas.</p>
                <ul v-else class="lista-rubros">
                    <li v-for="(actividad, k) in indicador.actividades" :key="k">
                        <div class="lista-rubros__cuerpo">
                            <div class="form-control"><textarea rows="2" v-model="actividad.descripcion" :aria-label="'Actividad ' + (k + 1)" :aria-invalid="actividad.descripcion.trim() === ''"></textarea></div>
                        </div>
                        <app-button btn="eliminar" size="sm" title="Quitar la actividad" aria-label="Quitar la actividad" @click="quitarActividad(indicador, actividad)"></app-button>
                    </li>
                </ul>
                <div class="formulario-fila">
                    <div class="form-control campo-xl">
                        <label class="form-label" :for="'actividad' + indicador.codigo">Actividad nueva</label>
                        <input type="text" :id="'actividad' + indicador.codigo" placeholder="Escríbala y presione Enter" v-model="indicador.nueva" @keyup.enter="agregarActividad(indicador)">
                    </div>
                    <div class="form-control campo-accion"><button type="button" class="btn btn-primary" @click="agregarActividad(indicador)">Agregar</button></div>
                </div>
            </section>
        </div>

        <div v-if="intPaso === 4" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_resumen.php'; ?>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl v-if="recursos.length" class="datos-rubro">
            <div><dt>Fuentes</dt><dd>{{ recursos.length }}</dd></div>
            <div><dt>Inicial</dt><dd>{{ dinero(totalParte('inicial')) }}</dd></div>
            <div v-if="tieneModificaciones"><dt>Modificaciones</dt><dd>{{ dinero(total - totalParte('inicial')) }}</dd></div>
            <div><dt>Valor vigente</dt><dd class="fw-bold">{{ dinero(total) }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="intPaso < pasos.length" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
        </div>
    </section>
