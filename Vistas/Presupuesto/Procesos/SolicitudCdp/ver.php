<?php
/**
 * Presupuesto > Solicitud de CDP > Ver: los datos de la solicitud a la
 * izquierda, el resumen con su CDP a la derecha y, debajo, los rubros y las
 * vigencias futuras. Estilos: "Pantallas en paneles", "Buscar y ver CDP" y
 * "Solicitud de CDP" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_ver.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="consecutivo" value="<?= (int) $data['consecutivo'] ?>">

    <template v-if="objSolicitud.number">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">
            <template v-if="blnPuedeEditarRubros">Puede modificar la fecha, el objeto, los rubros y las vigencias futuras (botón Guardar).</template>
            <template v-else-if="blnPuedeGuardar">Puede modificar la fecha, el objeto y las vigencias futuras (botón Guardar).</template>
            <template v-else-if="objSolicitud.status == 'N'">La solicitud está anulada: solo se puede consultar e imprimir.</template>
            <template v-else>Solo puede consultar e imprimir la solicitud.</template>
            <template v-if="objAnulacion && objAnulacion.posible"> También puede anularla con el botón Anular.</template>
        </p>
        <estado-formulario v-if="blnPuedeGuardar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Solicitud de CDP</h2>
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" title="Solicitud anterior" :disabled="!objSolicitud.previous" @click="ir(objSolicitud.previous)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" aria-label="Número de la solicitud" title="Escriba otro número para abrirla" v-model="strNumero" @change="ir(Number(strNumero))" inputmode="numeric">
                        <button type="button" class="btn btn-primary btn-sm" title="Solicitud siguiente" :disabled="!objSolicitud.next" @click="ir(objSolicitud.next)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta">Vigencia {{ objSolicitud.fiscalYear }}</span>
                    <span :class="['badge', estados[objSolicitud.status]?.clase ?? 'badge-warning']">{{ estados[objSolicitud.status]?.nombre ?? objSolicitud.status }}</span>
                </div>
            </header>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="solicitud-fecha">Fecha de la solicitud<span class="text-danger">*</span></label>
                    <input id="solicitud-fecha" type="date" v-model="objEdicion.request_date" :disabled="!blnPuedeGuardar">
                    <span class="celda-secundaria">Vence el {{ dmy(strVencimiento) }}</span>
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="solicitud-objeto">Objeto<span class="text-danger">*</span></label>
                    <textarea id="solicitud-objeto" class="form-textarea" rows="4" v-model="objEdicion.purpose" :disabled="!blnPuedeGuardar"></textarea>
                </div>
            </div>
            <dl class="datos-rubro datos-rubro--fondo">
                <div class="datos-rubro__completo"><dt>Plan de adquisiciones</dt>
                    <dd v-if="!Number(objSolicitud.procurement.id)">No aplica</dd>
                    <dd v-else>{{ objSolicitud.procurement.code }} - {{ objSolicitud.procurement.description }}{{ objSolicitud.procurement.method ? ' · ' + objSolicitud.procurement.method : '' }}</dd>
                </div>
                <div><dt>Tipo de presupuesto</dt><dd>{{ tiposPresupuesto[objSolicitud.budgetType] ?? objSolicitud.budgetType }}</dd></div>
                <div v-if="objSolicitud.expenseType"><dt>Tipo de gasto</dt><dd :title="objSolicitud.expenseTypeName">{{ objSolicitud.expenseType }} - {{ objSolicitud.expenseTypeName }}</dd></div>
                <div v-if="objSolicitud.sector"><dt>Sector</dt><dd :title="objSolicitud.sectorName">{{ objSolicitud.sector }} - {{ objSolicitud.sectorName }}</dd></div>
                <div v-if="objSolicitud.documentType == 2"><dt>Acto administrativo</dt><dd>{{ objSolicitud.actNumber }} del {{ dmy(objSolicitud.actDate) }}</dd></div>
                <div v-else><dt>Tipo de contrato</dt><dd>{{ tiposContrato[objSolicitud.contractType] ?? 'Sin registrar' }}</dd></div>
            </dl>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span class="panel-formulario__contador">{{ objEdicion.lines.length }} {{ objEdicion.lines.length == 1 ? 'rubro' : 'rubros' }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra resumen-modificacion__cifra--completa">
                    <span>Valor de la solicitud</span>
                    <strong>${{ $formatNumber(totalLineas) }}</strong>
                </div>
                <div v-if="totalVigenciasFuturas" class="resumen-modificacion__cifra">
                    <span>Vigencias futuras</span>
                    <strong>${{ $formatNumber(totalVigenciasFuturas) }}</strong>
                </div>
            </div>
            <dl class="datos-rubro datos-rubro--fondo">
                <div class="datos-rubro__completo"><dt>Área solicitante</dt><dd>{{ objSolicitud.areaName }}</dd></div>
                <div><dt>CDP</dt>
                    <dd v-if="objSolicitud.cdp"><a :href="urlCdp" title="Abrir el CDP hecho con esta solicitud">Nº {{ objSolicitud.cdp }} de {{ objSolicitud.fiscalYear }}</a></dd>
                    <dd v-else>Sin CDP</dd>
                </div>
            </dl>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ strTab == 'actual' ? 'Rubros' : 'Vigencias futuras' }}</h2>
            <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Vigencia de los rubros">
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'actual' }" :aria-checked="strTab == 'actual'" @click="strTab = 'actual'"><strong>Vigencia actual ({{ objEdicion.lines.length }})</strong></button>
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'futuras' }" :aria-checked="strTab == 'futuras'" @click="strTab = 'futuras'"><strong>Vigencias futuras ({{ objEdicion.future_years.lines.length }})</strong></button>
            </div>
        </header>
        <div v-show="strTab === 'actual'">
            <p v-if="blnPuedeGuardar && !blnPuedeEditarRubros && strMotivoRubros" class="nota-ayuda">Los rubros no se pueden cambiar: {{ strMotivoRubros }}</p>
            <editor-lineas v-model="objEdicion.lines" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budgetType" :tipo-gasto="objSolicitud.expenseType"
                :sector="objSolicitud.sector" :solicitud="objSolicitud.id" :editable="blnPuedeEditarRubros"></editor-lineas>
        </div>
        <div v-show="strTab === 'futuras'">
            <vigencias-futuras v-model="objEdicion.future_years" :editable="blnPuedeGuardar"></vigencias-futuras>
        </div>
    </section>
    </template>
    <div v-else class="panel-formulario__vacio"><strong>{{ isLoading ? 'Cargando…' : strError }}</strong></div>
</div>
<?php footerAdmin($data); ?>
