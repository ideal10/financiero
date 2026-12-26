<?php
/**
 * La solicitud completa, para leer: cuánto pide, los datos, los certificados de
 * los que sale, los requisitos si es un contrato y los rubros. Es el paso Revisar y la ficha de Ver.
 */
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isEditable && hayCambios ? 'Lo que va a guardar' : 'Datos de la solicitud' }}</h2></header>
                <div class="neto-pagar">
                    <div class="neto-pagar__valor">
                        <span class="neto-pagar__titulo">Valor de la solicitud</span>
                        <strong>${{ $formatNumber(totalLineas) }}</strong>
                    </div>
                    <dl class="neto-pagar__cuenta">
                        <div v-for="certificado in arrCertificados" :key="certificado.id"><dt><a :href="urlCertificado(certificado)" target="_blank" rel="noopener" title="Abrir el certificado en otra pestaña">Certificado de proyecto {{ certificado.number }}</a><span class="celda-secundaria">Del {{ dmy(certificado.date) }}</span></dt><dd>${{ $formatNumber(totalDe(certificado)) }}</dd></div>
                        <div v-if="hayFuturas"><dt>Vigencias futuras<span class="celda-secundaria">Aparte del valor</span></dt><dd>${{ $formatNumber(totalFuturas) }}</dd></div>
                    </dl>
                </div>
                <dl class="datos-rubro">
                    <div><dt>Fecha</dt><dd>{{ dmy(objSolicitud.request_date) || '—' }}</dd></div>
                    <div><dt>Vence</dt><dd>{{ dmy(strVencimiento) || '—' }}</dd></div>
                    <div v-if="objGuardada"><dt>CDP</dt>
                        <dd v-if="objGuardada.cdp"><a :href="urlCdp" title="Abrir el CDP hecho con esta solicitud">N.º {{ objGuardada.cdp }} de {{ objGuardada.fiscalYear }}</a></dd>
                        <dd v-else>Sin CDP</dd>
                    </div>
                    <div><dt>Tipo de presupuesto</dt><dd>{{ tiposPresupuesto[objSolicitud.budget_type] ?? '—' }}</dd></div>
                    <div v-if="strNombreGasto"><dt>Tipo de gasto</dt><dd :title="strNombreGasto">{{ strNombreGasto }}</dd></div>
                    <div v-if="strSector"><dt>Sector</dt><dd :title="strSector">{{ strSector }}</dd></div>
                    <div v-if="objSolicitud.document_type === '2'"><dt>Acto administrativo</dt><dd>{{ objSolicitud.act_number || '—' }} del {{ dmy(objSolicitud.act_date) }}</dd></div>
                    <div v-else><dt>Tipo de contrato</dt><dd>{{ tiposContrato[objSolicitud.contract_type] ?? 'Sin registrar' }}</dd></div>
                </dl>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Área solicitante</dt><dd>{{ strNombreArea || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Plan de adquisiciones</dt>
                        <dd v-if="isContrato && objCertificadoPaa"><a :href="urlCertificadoPaa(objCertificadoPaa)" target="_blank" rel="noopener" title="Abrir el certificado en otra pestaña">Certificado {{ objCertificadoPaa.number }} del {{ dmy(objCertificadoPaa.date) }}</a> · Código {{ objCertificadoPaa.plan_code }} - {{ objCertificadoPaa.purpose }}{{ objCertificadoPaa.method ? ' · ' + objCertificadoPaa.method : '' }}</dd>
                        <dd v-else-if="strPaaSinCertificado">{{ strPaaSinCertificado }}</dd>
                        <dd v-else>{{ isContrato ? '—' : 'No aplica' }}</dd>
                    </div>
                    <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ objSolicitud.purpose || '—' }}</dd></div>
                </dl>
            </section>
            <section v-if="muestraRequisitos" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Requisitos para contratar</h2><span class="badge" :class="isListaParaContratar ? 'badge-success' : 'badge-warning'">{{ isListaParaContratar ? 'Listo para contratar' : 'Aún no' }}</span></header>
                <ul class="lista-verificacion" aria-label="Requisitos para contratar">
                    <li v-for="requisito in requisitosContrato" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                        <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span><div>{{ requisito.nombre }}<div class="celda-secundaria">{{ requisito.detalle }}</div></div>
                    </li>
                </ul>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Rubros <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2></header>
                <editor-lineas :model-value="arrLineas" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budget_type" :certificados="arrCertificados" :editable="false"></editor-lineas>
            </section>
