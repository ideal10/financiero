<?php
/**
 * La solicitud de CDP en cuatro pasos (soporte, rubros, solicitante y revisar),
 * como la solicitud de proyecto de Planeación. Lo usan Crear y Ver cuando se
 * puede cambiar toda. Datos y métodos: solicitud_cdp.js; los pasos:
 * assets/js/utils/pasos_formulario.js.
 *
 * @var array<string, mixed> $data  botones
 * @var string $textoGuardar  el botón del último paso
 */
?>
    <nav aria-label="Pasos de la solicitud">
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
        <div v-show="intPaso === 1" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Con qué se soporta?</h2></header>
                <div class="opciones-tarjeta" role="radiogroup" aria-label="Con qué se soporta">
                    <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': isContrato }" :aria-checked="isContrato" @click="objSolicitud.document_type = '1'">
                        <strong>Contrato</strong><span>Necesita el certificado del plan de adquisiciones; si es de inversión, se recomienda el de proyecto</span>
                    </button>
                    <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': !isContrato }" :aria-checked="!isContrato" @click="objSolicitud.document_type = '2'">
                        <strong>Acto administrativo</strong><span>No exige esos certificados</span>
                    </button>
                </div>
                <div class="panel-formulario__rejilla">
                    <template v-if="isContrato">
                        <div class="selector-catalogo campo-doble" :class="{ 'selector-catalogo--elegido': objCertificadoPaa }" role="button" tabindex="0" @click="abrirCertificadosPaa()" @keyup.enter="abrirCertificadosPaa()">
                            <span class="selector-catalogo__etiqueta">Certificado del plan de adquisiciones<span class="text-danger">*</span></span>
                            <span v-if="objCertificadoPaa" class="selector-catalogo__valor" :title="objCertificadoPaa.purpose"><strong>{{ objCertificadoPaa.number }}</strong>{{ objCertificadoPaa.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para elegir uno de los vigentes de {{ strVigencia }}</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="contrato">Tipo de contrato<span class="text-danger">*</span></label>
                            <select id="contrato" v-model="objSolicitud.contract_type">
                                <option value="">Seleccione</option>
                                <option v-for="(nombre, codigo) in tiposContrato" :key="codigo" :value="codigo">{{ nombre }}</option>
                            </select>
                        </div>
                    </template>
                    <template v-else>
                        <div class="form-control">
                            <label class="form-label" for="acto">Número del acto<span class="text-danger">*</span></label>
                            <input id="acto" type="text" v-model="objSolicitud.act_number" inputmode="numeric">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fecha-acto">Fecha del acto<span class="text-danger">*</span></label>
                            <input id="fecha-acto" type="date" v-model="objSolicitud.act_date">
                        </div>
                    </template>
                </div>
                <template v-if="isContrato">
                    <dl v-if="objCertificadoPaa" class="datos-rubro">
                        <div><dt>Fecha del certificado</dt><dd>{{ dmy(objCertificadoPaa.date) }}</dd></div>
                        <div><dt>Código del plan</dt><dd>{{ objCertificadoPaa.plan_code }}</dd></div>
                        <div><dt>Certificado por</dt><dd>${{ $formatNumber(objCertificadoPaa.value) }}</dd></div>
                        <div><dt>Por solicitar</dt><dd class="fw-bold">${{ $formatNumber(objCertificadoPaa.available) }}</dd></div>
                    </dl>
                    <p v-else-if="strPaaSinCertificado" class="nota-ayuda">Esta solicitud solo tiene el código del plan: {{ strPaaSinCertificado }}. Para guardarla, escoja su certificado.</p>
                    <p v-if="objCertificadoPaa?.similar.length" class="nota-ayuda nota-ayuda--alerta">Este certificado {{ textoParecidasPaa(objCertificadoPaa) }}. Revise antes de pedirlo otra vez.</p>
                </template>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿De qué presupuesto sale?</h2></header>
                <div class="panel-formulario__rejilla">
                    <elegir-fecha v-model="objSolicitud.request_date" etiqueta="Fecha de la solicitud" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                    <div class="form-control">
                        <label class="form-label" for="presupuesto">Tipo de presupuesto<span class="text-danger">*</span></label>
                        <select id="presupuesto" :value="objSolicitud.budget_type" @change="cambiarTipoPresupuesto($event)">
                            <option value="">Seleccione</option>
                            <option v-for="(nombre, codigo) in tiposPresupuesto" :key="codigo" :value="codigo">{{ nombre }}</option>
                        </select>
                    </div>
                    <div v-if="requiereTipoGasto" class="form-control campo-ancho">
                        <label class="form-label" for="gasto">Tipo de gasto<span class="text-danger">*</span></label>
                        <select id="gasto" v-model="objSolicitud.expense_type">
                            <option value="">Seleccione</option>
                            <option v-for="tipo in arrTiposGasto" :key="tipo.code" :value="tipo.code">{{ tipo.code }} - {{ tipo.name }}</option>
                        </select>
                    </div>
                </div>
            </section>
            <section v-if="admiteCertificados" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isContrato ? '¿De qué certificados de proyecto sale?' : '¿Sale de un certificado de proyecto?' }} <span v-if="arrCertificados.length" class="panel-formulario__contador">{{ arrCertificados.length }}</span></h2></header>
                <p class="m-0">{{ isContrato ? 'Lo recomendado en un contrato de inversión es que salga de ellos.' : '' }} Puede agregar <strong>uno o varios</strong>. Cada uno trae sus rubros de inversión con lo que le falta por solicitar, el área y el objeto.</p>
                <div class="panel-formulario__rejilla">
                    <div class="selector-catalogo campo-ancho" role="button" tabindex="0" @click="abrirCertificados()" @keyup.enter="abrirCertificados()">
                        <span class="selector-catalogo__etiqueta">{{ arrCertificados.length ? 'Agregar más certificados (opcional)' : 'Certificados de proyecto' }}</span>
                        <span class="selector-catalogo__vacio">Clic para elegir uno o varios de los vigentes de {{ strVigencia }}</span>
                    </div>
                </div>
                <ul v-if="arrCertificados.length" class="lista-rubros">
                    <li v-for="certificado in arrCertificados" :key="certificado.id">
                        <div class="lista-rubros__cuerpo">
                            <strong>Certificado {{ certificado.number }}</strong> {{ certificado.purpose }}
                            <div class="celda-secundaria">Del {{ dmy(certificado.date) }} · Por solicitar: ${{ $formatNumber(certificado.available) }} · En esta solicitud: ${{ $formatNumber(totalDe(certificado)) }}</div>
                            <div v-if="certificado.similar.length" class="text-danger">{{ textoParecidas(certificado).replace(/^p/, 'P') }}. Revise antes de pedirlo otra vez.</div>
                            <div v-if="!lineasDe(certificado).length" class="text-danger">Ninguno de sus rubros está en la solicitud: no quedará amarrado a ella.</div>
                        </div>
                        <app-button btn="eliminar" size="sm" title="Quitar el certificado y sus rubros" aria-label="Quitar el certificado y sus rubros" @click="quitarCertificado(certificado)"></app-button>
                    </li>
                </ul>
            </section>
        </div>

        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_menor_valor.php'; ?>
<?php require __DIR__.'/_sin_certificado.php'; ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>¿Cuánto necesita y de qué rubros? <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                    <span v-if="strSector" class="panel-formulario__etiqueta" title="Lo toma del rubro de inversión">Sector {{ strSector }}</span>
                </header>
                <editor-lineas v-model="arrLineas" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budget_type" :tipo-gasto="objSolicitud.expense_type"
                    :sector="objSolicitud.sector" :solicitud="objGuardada?.id ?? 0" :certificados="arrCertificados" @sector="elegirSector"></editor-lineas>
            </section>
<?php require __DIR__.'/_futuras.php'; ?>
        </div>

        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Quién solicita y para qué?</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="area">Área solicitante<span class="text-danger">*</span></label>
                        <select id="area" v-model="objSolicitud.area">
                            <option value="">Seleccione</option>
                            <option v-for="area in arrAreas" :key="area.code" :value="String(area.code)">{{ area.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="objeto">Objeto<span class="text-danger">*</span></label>
                        <textarea id="objeto" class="formulario-textarea" rows="3" v-model="objSolicitud.purpose" placeholder="Se copia del certificado y se puede cambiar"></textarea>
                    </div>
                </div>
            </section>
        </div>

        <div v-if="isUltimoPaso" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_menor_valor.php'; ?>
<?php require __DIR__.'/_sin_certificado.php'; ?>
            <p v-for="aviso in avisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ aviso }}</p>
<?php
require __DIR__.'/_resumen.php';
?>
            <section v-if="hayFuturas" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Vigencias futuras <span class="panel-formulario__contador">{{ objVigencias.lines.length }}</span></h2></header>
                <vigencias-futuras :model-value="objVigencias" :editable="false"></vigencias-futuras>
            </section>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl class="datos-rubro">
            <div><dt>Valor de la solicitud</dt><dd class="fw-bold">${{ $formatNumber(totalLineas) }}</dd></div>
            <div><dt>Rubros</dt><dd>{{ arrLineas.length }}</dd></div>
            <div><dt>Vence</dt><dd title="120 días después de la fecha, sin pasar del 31 de diciembre">{{ dmy(strVencimiento) || '—' }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="!isUltimoPaso" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
<?php if (! empty($data['botones']['guardar']['mostrar'])) { ?>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
<?php } ?>
        </div>
    </section>
