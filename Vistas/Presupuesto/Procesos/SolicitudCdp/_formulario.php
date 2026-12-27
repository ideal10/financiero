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
            <ui-panel title="¿Con qué se soporta?">
                <ui-option-cards v-model="objSolicitud.document_type" :options="opcionesSoporte" aria-label="Con qué se soporta"></ui-option-cards>
                <div class="panel-formulario__rejilla">
                    <template v-if="isContrato">
                        <div class="selector-catalogo campo-doble" :class="{ 'selector-catalogo--elegido': objCertificadoPaa }" role="button" tabindex="0" @click="abrirCertificadosPaa()" @keyup.enter="abrirCertificadosPaa()">
                            <span class="selector-catalogo__etiqueta">Certificado del plan de adquisiciones<span class="text-danger">*</span></span>
                            <span v-if="objCertificadoPaa" class="selector-catalogo__valor" :title="objCertificadoPaa.purpose"><strong>{{ objCertificadoPaa.number }}</strong>{{ objCertificadoPaa.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para elegir uno de los vigentes de {{ strVigencia }}</span>
                        </div>
                        <ui-select id="contrato" label="Tipo de contrato" required placeholder="Seleccione" v-model="objSolicitud.contract_type" :options="opcionesContrato"></ui-select>
                    </template>
                    <template v-else>
                        <ui-input id="acto" label="Número del acto" required inputmode="numeric" v-model="objSolicitud.act_number"></ui-input>
                        <ui-date-input id="fecha-acto" label="Fecha del acto" required v-model="objSolicitud.act_date"></ui-date-input>
                    </template>
                </div>
                <template v-if="isContrato">
                    <dl v-if="objCertificadoPaa" class="datos-rubro">
                        <div><dt>Fecha del certificado</dt><dd>{{ dmy(objCertificadoPaa.date) }}</dd></div>
                        <div><dt>Código del plan</dt><dd>{{ objCertificadoPaa.plan_code }}</dd></div>
                        <div><dt>Certificado por</dt><dd>${{ $formatNumber(objCertificadoPaa.value) }}</dd></div>
                        <div><dt>Por solicitar</dt><dd class="fw-bold">${{ $formatNumber(objCertificadoPaa.available) }}</dd></div>
                    </dl>
                    <ui-alert v-else-if="strPaaSinCertificado" tone="warning">Esta solicitud solo tiene el código del plan: {{ strPaaSinCertificado }}. Para guardarla, escoja su certificado.</ui-alert>
                    <ui-alert v-if="objCertificadoPaa?.similar.length" tone="danger">Este certificado {{ textoParecidasPaa(objCertificadoPaa) }}. Revise antes de pedirlo otra vez.</ui-alert>
                </template>
            </ui-panel>
            <ui-panel title="¿De qué presupuesto sale?">
                <div class="panel-formulario__rejilla">
                    <elegir-fecha v-model="objSolicitud.request_date" etiqueta="Fecha de la solicitud" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                    <ui-select id="presupuesto" :key="intPresupuesto" label="Tipo de presupuesto" required placeholder="Seleccione" :model-value="objSolicitud.budget_type" :options="opcionesPresupuesto" @update:model-value="cambiarTipoPresupuesto($event)"></ui-select>
                    <ui-select v-if="requiereTipoGasto" id="gasto" class="campo-ancho" label="Tipo de gasto" required placeholder="Seleccione" v-model="objSolicitud.expense_type" :options="opcionesGasto"></ui-select>
                </div>
            </ui-panel>
            <ui-panel v-if="admiteCertificados" :title="isContrato ? '¿De qué certificados de proyecto sale?' : '¿Sale de un certificado de proyecto?'" :count="arrCertificados.length || null">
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
                        <ui-button variant="danger-outline" size="sm" icon="trash" icon-only label="Quitar el certificado y sus rubros" @click="quitarCertificado(certificado)"></ui-button>
                    </li>
                </ul>
            </ui-panel>
        </div>

        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_menor_valor.php'; ?>
<?php require __DIR__.'/_sin_certificado.php'; ?>
            <ui-panel title="¿Cuánto necesita y de qué rubros?" :count="arrLineas.length">
                <template #actions><ui-badge v-if="strSector" title="Lo toma del rubro de inversión">Sector {{ strSector }}</ui-badge></template>
                <editor-lineas v-model="arrLineas" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budget_type" :tipo-gasto="objSolicitud.expense_type"
                    :sector="objSolicitud.sector" :solicitud="objGuardada?.id ?? 0" :certificados="arrCertificados" @sector="elegirSector"></editor-lineas>
            </ui-panel>
<?php require __DIR__.'/_futuras.php'; ?>
        </div>

        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <ui-panel title="¿Quién solicita y para qué?">
                <div class="panel-formulario__rejilla">
                    <ui-select id="area" class="campo-ancho" label="Área solicitante" required placeholder="Seleccione" v-model="objSolicitud.area" :options="opcionesArea"></ui-select>
                    <ui-textarea id="objeto" class="campo-ancho" label="Objeto" required placeholder="Se copia del certificado y se puede cambiar" v-model="objSolicitud.purpose"></ui-textarea>
                </div>
            </ui-panel>
        </div>

        <div v-if="isUltimoPaso" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_menor_valor.php'; ?>
<?php require __DIR__.'/_sin_certificado.php'; ?>
            <ui-alert v-for="aviso in avisos" :key="aviso" tone="danger">{{ aviso }}</ui-alert>
<?php
require __DIR__.'/_resumen.php';
?>
            <ui-panel v-if="hayFuturas" title="Vigencias futuras" :count="objVigencias.lines.length">
                <vigencias-futuras :model-value="objVigencias" :editable="false"></vigencias-futuras>
            </ui-panel>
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
            <ui-button v-if="intPaso > 1" @click="irPaso(intPaso - 1)">Atrás</ui-button>
            <ui-button v-if="!isUltimoPaso" variant="primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</ui-button>
<?php if (! empty($data['botones']['guardar']['mostrar'])) { ?>
            <ui-button v-else variant="primary" icon="save" :disabled="isLoading || !hayCambios" @click="save()"><?= $textoGuardar ?></ui-button>
<?php } ?>
        </div>
    </section>
