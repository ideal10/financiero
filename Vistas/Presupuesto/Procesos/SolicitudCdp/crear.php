<?php
/**
 * Presupuesto > Solicitud de CDP > Crear: los datos de la solicitud en tres
 * pasos, a la derecha el resumen con lo que falta para guardar y, debajo, los
 * rubros y las vigencias futuras. Estilos: "Pantallas en paneles", "RP
 * básico" y "Solicitud de CDP" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_crear.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<modal-lista v-if="blnModalPaa" titulo="Plan anual de adquisiciones" :filas="arrPaa" :columnas="columnasPaa" @elegir="elegirPaa" @cerrar="blnModalPaa = false"></modal-lista>
<div class="pantalla-paneles">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Llene los datos, agregue los rubros y guarde. El valor de la solicitud es la suma de sus rubros. El número de la solicitud se asigna al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Solicitud de CDP</h2>
                <span v-if="strVencimiento" class="panel-formulario__etiqueta" title="120 días después de la fecha, sin pasar del 31 de diciembre">Vence el {{ dmy(strVencimiento) }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>Quién solicita</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="solicitud-fecha">Fecha de la solicitud<span class="text-danger">*</span></label>
                    <input id="solicitud-fecha" type="date" v-model="objSolicitud.request_date" :min="strFechaMinima">
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="solicitud-area">Área solicitante<span class="text-danger">*</span></label>
                    <select id="solicitud-area" v-model="objSolicitud.area">
                        <option value="">Seleccione</option>
                        <option v-for="area in objCatalogos.areas" :key="area.code" :value="area.code">{{ area.name }}</option>
                    </select>
                </div>
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objPaa }"
                    role="button" tabindex="0" @click="blnModalPaa = true" @keydown.enter.prevent="blnModalPaa = true" @keydown.space.prevent="blnModalPaa = true">
                    <span class="selector-catalogo__etiqueta">Plan anual de adquisiciones<span class="text-danger">*</span></span>
                    <span v-if="objPaa && !objPaa.id" class="selector-catalogo__valor"><strong>No aplica</strong>La solicitud no sale del plan</span>
                    <span v-else-if="objPaa" class="selector-catalogo__valor" :title="objPaa.description"><strong>{{ objPaa.code }}</strong>{{ objPaa.description }}{{ objPaa.method ? ' · ' + objPaa.method : '' }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el código, o escoger «No aplica»</span>
                </div>
            </div>

            <p class="panel-formulario__paso"><span>2</span>Presupuesto y soporte</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="solicitud-presupuesto">Tipo de presupuesto<span class="text-danger">*</span></label>
                    <select id="solicitud-presupuesto" v-model="objSolicitud.budget_type" @change="cambiarTipoPresupuesto()">
                        <option value="">Seleccione</option>
                        <option v-for="(nombre, codigo) in tiposPresupuesto" :key="codigo" :value="codigo">{{ nombre }}</option>
                    </select>
                </div>
                <div v-if="requiereTipoGasto" class="form-control campo-doble">
                    <label class="form-label" for="solicitud-gasto">Tipo de gasto<span class="text-danger">*</span></label>
                    <select id="solicitud-gasto" v-model="objSolicitud.expense_type">
                        <option value="">Seleccione</option>
                        <option v-for="tipo in arrTiposGasto" :key="tipo.code" :value="tipo.code">{{ tipo.code }} - {{ tipo.name }}</option>
                    </select>
                </div>
                <div v-if="['2', '3'].includes(objSolicitud.budget_type)" class="form-control campo-doble">
                    <label class="form-label" for="solicitud-sector">Sector<span v-if="objSolicitud.budget_type === '2'" class="text-danger">*</span></label>
                    <input id="solicitud-sector" type="text" disabled :value="objSolicitud.sector ? objSolicitud.sector + ' - ' + strNombreSector : ''" placeholder="Lo toma del rubro de inversión">
                </div>
            </div>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <span class="form-label">Se soporta con<span class="text-danger">*</span></span>
                    <div class="segmentado" role="radiogroup" aria-label="Se soporta con">
                        <button v-for="(nombre, codigo) in { 1: 'Contrato', 2: 'Acto adm.' }" :key="codigo" type="button" role="radio" :aria-checked="objSolicitud.document_type == codigo"
                            :class="{ 'segmentado--activo': objSolicitud.document_type == codigo }" :title="codigo == 2 ? 'Acto administrativo' : ''" @click="objSolicitud.document_type = codigo">{{ nombre }}</button>
                    </div>
                </div>
                <div v-if="objSolicitud.document_type === '1'" class="form-control campo-doble">
                    <label class="form-label" for="solicitud-contrato">Tipo de contrato<span class="text-danger">*</span></label>
                    <select id="solicitud-contrato" v-model="objSolicitud.contract_type">
                        <option value="">Seleccione</option>
                        <option v-for="(nombre, codigo) in tiposContrato" :key="codigo" :value="codigo">{{ nombre }}</option>
                    </select>
                </div>
                <template v-else>
                    <div class="form-control">
                        <label class="form-label" for="solicitud-acto">Número del acto<span class="text-danger">*</span></label>
                        <input id="solicitud-acto" type="text" v-model="objSolicitud.act_number" inputmode="numeric">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="solicitud-fecha-acto">Fecha del acto<span class="text-danger">*</span></label>
                        <input id="solicitud-fecha-acto" type="date" v-model="objSolicitud.act_date">
                    </div>
                </template>
            </div>

            <p class="panel-formulario__paso"><span>3</span>Objeto</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control campo-ancho">
                    <label class="form-label" for="solicitud-objeto">Objeto<span class="text-danger">*</span></label>
                    <textarea id="solicitud-objeto" class="form-textarea" rows="3" v-model="objSolicitud.purpose" placeholder="Se copia del plan de adquisiciones y se puede cambiar"></textarea>
                </div>
            </div>
        </section>

        <section class="panel-formulario rp-basico__resumen">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span v-if="arrLineas.length" class="panel-formulario__contador">{{ arrLineas.length }} {{ arrLineas.length == 1 ? 'rubro' : 'rubros' }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': totalLineas > 0 }">
                    <span>Valor de la solicitud</span>
                    <strong>${{ $formatNumber(totalLineas) }}</strong>
                    <span>Es la suma de los rubros</span>
                </div>
            </div>
            <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                    <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                </li>
            </ul>
<?php if (!empty($data['botones']['guardar']['mostrar'])) { ?>
            <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="blnGuardando" @click="save()">Guardar solicitud</button>
<?php } ?>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ strTab == 'actual' ? 'Rubros' : 'Vigencias futuras' }}</h2>
            <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Vigencia de los rubros">
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'actual' }" :aria-checked="strTab == 'actual'" @click="strTab = 'actual'"><strong>Vigencia actual ({{ arrLineas.length }})</strong></button>
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'futuras' }" :aria-checked="strTab == 'futuras'" @click="strTab = 'futuras'"><strong>Vigencias futuras ({{ objVigencias.lines.length }})</strong></button>
            </div>
        </header>
        <div v-show="strTab === 'actual'">
            <editor-lineas v-model="arrLineas" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budget_type" :tipo-gasto="objSolicitud.expense_type"
                :sector="objSolicitud.sector" @sector="elegirSector"></editor-lineas>
        </div>
        <div v-show="strTab === 'futuras'">
            <vigencias-futuras v-model="objVigencias"></vigencias-futuras>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
