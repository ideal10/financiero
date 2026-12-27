<?php
/**
 * El registro completo, para leer: el valor, los datos, los items, los anexos
 * que tiene y, ya guardado, la minuta, el acta de inicio y sus adiciones. Es el
 * paso Revisar y la ficha de un registro que solo se consulta.
 */
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isEditable && hayCambios ? 'Lo que va a guardar' : 'Datos del registro' }}</h2></header>
                <div class="neto-pagar">
                    <div class="neto-pagar__valor">
                        <span class="neto-pagar__titulo">Valor del contrato</span>
                        <strong>${{ $formatNumber(objForm.value) }}</strong>
                    </div>
                    <dl class="neto-pagar__cuenta">
                        <div><dt>{{ isAlmacen ? 'Artículos' : 'Items' }} ({{ listaItems.length }})<span class="celda-secundaria">Puede ser distinto del valor</span></dt><dd>${{ $formatNumber(total(listaItems)) }}</dd></div>
                        <template v-if="arrAdiciones.length">
                            <div><dt>Adiciones ({{ arrAdiciones.length }})</dt><dd>${{ $formatNumber(totalAdiciones) }}</dd></div>
                            <div><dt>Contrato con adiciones</dt><dd>${{ $formatNumber(Number(objForm.value) + totalAdiciones) }}</dd></div>
                        </template>
                    </dl>
                </div>
                <dl class="datos-rubro">
                    <div><dt>Fecha de registro</dt><dd>{{ fechaDmy(objForm.date) || '—' }}</dd></div>
                    <div><dt>CDP</dt><dd><a v-if="objForm.cdp" :href="urlCdp" target="_blank" rel="noopener" title="Abrir el CDP en otra pestaña">N.º {{ objForm.cdp }} de {{ objForm.cdpFiscalYear }}</a><template v-else>—</template></dd></div>
                    <div v-if="objForm.isAddition"><dt>Es adición de</dt><dd>Registro {{ objForm.principalNumber || '—' }}</dd></div>
                    <div v-if="objForm.isReserve"><dt>Reserva</dt><dd>Sí</dd></div>
                    <template v-if="isActo">
                        <div><dt>Acto administrativo</dt><dd>{{ objForm.actNumber || '—' }}{{ objForm.actDate ? ' del ' + fechaDmy(objForm.actDate) : '' }}</dd></div>
                    </template>
                    <template v-else>
                        <div><dt>Número de contrato</dt><dd>{{ objForm.contractNumber || '—' }}</dd></div>
                        <div><dt>Tipo de contrato</dt><dd>{{ nombreDe(arrTiposContrato, 'value', objForm.contractType, 'label') }}</dd></div>
                    </template>
                    <div><dt>Código SECOP</dt><dd><a v-if="strUrlSecop" :href="strUrlSecop" target="_blank" rel="noopener" title="Abrir el proceso en SECOP">{{ objForm.secopCode || 'Ver proceso' }}</a><template v-else>{{ objForm.secopCode || '—' }}</template></dd></div>
                    <div><dt>Inicia</dt><dd>{{ fechaDmy(objForm.startDate) || '—' }}</dd></div>
                    <div><dt>Duración</dt><dd>{{ strDuracion }}</dd></div>
                    <div><dt>Termina</dt><dd>{{ fechaDmy(strFechaTerminacion) || '—' }}</dd></div>
                    <div><dt>Garantías</dt><dd>{{ { S: 'Sí', N: 'No' }[objForm.guarantees] ?? '—' }}</dd></div>
                </dl>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ objForm.purpose || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Contratista</dt><dd>{{ persona(objForm.thirdParty, objForm.thirdPartyName) }}<div class="celda-secundaria">{{ objForm.bankAccount ? 'Cuenta ' + objForm.bankAccount : 'Sin cuenta bancaria' }}</div></dd></div>
                    <div class="datos-rubro__completo"><dt>Supervisor</dt><dd>{{ persona(objForm.supervisor, objForm.supervisorName) }}<div v-if="objForm.supervisorPost" class="celda-secundaria">{{ objForm.supervisorPost }}</div></dd></div>
                    <div v-if="objForm.assignee" class="datos-rubro__completo"><dt>Cesión de contrato</dt><dd>{{ persona(objForm.assignee, objForm.assigneeName) }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Forma de pago</dt><dd>{{ objForm.paymentTerms || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Plan de adquisiciones</dt><dd>{{ strPaa || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Contratación SECOP</dt><dd>{{ nombreDe(arrTiposSecop, 'id', objForm.secopType, 'name') }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Clase para gobernación</dt><dd>{{ nombreDe(arrTiposGobernacion, 'id', objForm.governmentType, 'name') }}</dd></div>
                </dl>
            </section>
            <section v-if="intId" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Minuta y acta de inicio</h2></header>
                <p class="celda-secundaria m-0">Se generan en Word con los datos guardados del registro y las plantillas cargadas por la entidad.</p>
                <div class="contrato-documentos">
                    <button type="button" class="btn btn-white" :disabled="isLoading" @click="descargarDocumento('minuta')">Generar minuta</button>
                    <button type="button" class="btn btn-white" :disabled="isLoading" @click="descargarDocumento('acta-inicio')">Descargar acta de inicio</button>
                </div>
            </section>
            <section v-if="arrAdiciones.length" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Adiciones del contrato <span class="panel-formulario__contador">{{ arrAdiciones.length }}</span></h2></header>
                <div class="overflow-auto">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center"><th style="width: 1%">Consecutivo</th><th style="width: 1%">Fecha</th><th style="width: 1%">CDP</th><th>Objeto</th><th style="width: 1%">Valor</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="adicion in arrAdiciones" :key="adicion.id" class="cursor-pointer" title="Doble clic para abrir la adición" @dblclick="irA(adicion.id)">
                                <td class="text-center"><a href="#" title="Abrir la adición" @click.prevent="irA(adicion.id)" @dblclick.stop>{{ adicion.number }}</a></td>
                                <td class="text-center text-nowrap">{{ adicion.linkedOn }}</td>
                                <td class="text-center">{{ adicion.cdp }}</td>
                                <td>{{ adicion.purpose }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(adicion.value) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isAlmacen ? 'Artículos de almacén' : 'Items del contrato' }} <span class="panel-formulario__contador">{{ listaItems.length }}</span></h2></header>
<?php
$quitable = false;
require __DIR__.'/_lista_items.php';
?>
            </section>
            <section v-if="isEditable" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Anexos</h2><button type="button" class="btn btn-white btn-sm" @click="mostrarPaso(4)">Ver los anexos</button></header>
                <dl class="datos-rubro">
                    <div v-for="etapa in etapas" :key="etapa.codigo"><dt>{{ etapa.nombre }}</dt><dd>{{ etapa.resumen }}<div v-if="etapa.nuevos" class="celda-secundaria">{{ etapa.nuevos }} sin guardar</div></dd></div>
                </dl>
            </section>
