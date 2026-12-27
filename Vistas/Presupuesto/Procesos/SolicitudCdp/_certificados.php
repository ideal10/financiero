<?php
/**
 * Las ventanas de la solicitud: los certificados vigentes del año, del plan de
 * adquisiciones (se elige uno) y de proyecto (se agregan uno o varios). Van antes de
 * page-scroll-body.
 */
?>
    <div v-if="strModal === 'paa'" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="tituloCertificadosPaa" @keydown.esc="strModal = ''">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloCertificadosPaa">Elegir el certificado del plan de adquisiciones · vigentes de {{ strVigencia }}</h5>
                    <button type="button" aria-label="Cerrar" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">Haga clic en el certificado. Si no aparece, pídalo en Almacén › Plan anual de adquisiciones › Solicitudes. «Parece ya solicitado» son los que otra solicitud, sin certificado amarrado, ya pidió por el mismo valor.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModalPaa">Buscar</label>
                            <input type="search" id="textoModalPaa" ref="buscarModalPaa" autocomplete="off" placeholder="Número, código del plan, objeto, modalidad o responsable" v-model="strBuscarModal">
                        </div>
                    </div>
                    <div class="segmentado" role="radiogroup" aria-label="Qué certificados ver">
                        <button v-for="opcion in opcionesModal" :key="opcion.valor" type="button" role="radio" :aria-checked="strFiltroModal === opcion.valor" :class="{ 'segmentado--activo': strFiltroModal === opcion.valor }" @click="strFiltroModal = opcion.valor">{{ opcion.nombre }} ({{ opcion.cantidad }})</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden mt-2">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Certificado</th>
                                    <th style="width: 1%">Código del plan</th>
                                    <th>Objeto</th>
                                    <th>Responsable</th>
                                    <th style="width: 1%">Certificado por</th>
                                    <th style="width: 1%">Por solicitar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in certificadosFiltrados" :key="fila.id" :class="{ 'cursor-pointer': fila.available > 0, 'fila-seleccionada': fila.id === objCertificadoPaa?.id }" :tabindex="fila.available > 0 ? 0 : null" @click="elegirCertificadoPaa(fila)" @keyup.enter="elegirCertificadoPaa(fila)">
                                    <td class="text-center"><strong>{{ fila.number }}</strong><div class="celda-secundaria text-nowrap">{{ dmy(fila.date) }}</div></td>
                                    <td class="text-center">{{ fila.plan_code }}</td>
                                    <td>{{ fila.purpose }}<div class="celda-secundaria">{{ fila.method }}</div>
                                        <div v-if="fila.similar.length" class="text-danger">{{ fila.similar.length > 1 ? 'Las solicitudes ' + fila.similar.join(', ') + ' piden lo mismo' : 'La solicitud ' + fila.similar[0] + ' pide lo mismo' }}</div>
                                    </td>
                                    <td>{{ fila.in_charge }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.available) }}</td>
                                </tr>
                                <tr v-if="!certificadosFiltrados.length">
                                    <td colspan="6" class="text-center">{{ isLoading ? 'Buscando…' : 'Ningún certificado coincide. Pruebe con menos palabras o con otro grupo.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="strModal === 'certificados'" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="tituloCertificados" @keydown.esc="strModal = ''">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloCertificados">Agregar certificados de proyecto · vigentes de {{ strVigencia }}</h5>
                    <button type="button" aria-label="Cerrar" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">Haga clic en el certificado para agregarlo. Si necesita <strong>varios</strong>, marque sus casillas y oprima Agregar. «Parece ya solicitado» son los que otra solicitud, sin certificado amarrado, ya pidió con los mismos rubros y valores.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" autocomplete="off" placeholder="Número, objeto, área, BPIN, proyecto, indicador o fuente" v-model="strBuscarModal">
                        </div>
                    </div>
                    <div class="segmentado" role="radiogroup" aria-label="Qué certificados ver">
                        <button v-for="opcion in opcionesModal" :key="opcion.valor" type="button" role="radio" :aria-checked="strFiltroModal === opcion.valor" :class="{ 'segmentado--activo': strFiltroModal === opcion.valor }" @click="strFiltroModal = opcion.valor">{{ opcion.nombre }} ({{ opcion.cantidad }})</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden mt-2">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Agregar</th>
                                    <th style="width: 1%">Certificado</th>
                                    <th>Objeto</th>
                                    <th>Proyecto</th>
                                    <th style="width: 1%">Certificado por</th>
                                    <th style="width: 1%">Por solicitar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in certificadosFiltrados" :key="fila.id" :class="{ 'cursor-pointer': !estaAgregado(fila) && fila.available > 0, 'fila-agregada': estaAgregado(fila), 'fila-seleccionada': arrMarcados.includes(fila.id) }" :tabindex="!estaAgregado(fila) && fila.available > 0 ? 0 : null" @click="elegirCertificado(fila)" @keyup.enter.self="elegirCertificado(fila)">
                                    <td class="text-center" @click.stop="marcarCertificado(fila)"><input type="checkbox" :checked="estaAgregado(fila) || arrMarcados.includes(fila.id)" :disabled="estaAgregado(fila) || !(fila.available > 0)" :aria-label="'Marcar el certificado ' + fila.number" @click.stop @change="marcarCertificado(fila)"></td>
                                    <td class="text-center"><strong>{{ fila.number }}</strong><div class="celda-secundaria text-nowrap">{{ dmy(fila.date) }}</div></td>
                                    <td>{{ fila.purpose }}<div class="celda-secundaria">{{ fila.area_name }}</div>
                                        <span v-if="estaAgregado(fila)" class="badge badge-info text-nowrap">Ya está en la solicitud</span>
                                        <div v-else-if="fila.similar.length" class="text-danger">{{ fila.similar.length > 1 ? 'Las solicitudes ' + fila.similar.join(', ') + ' piden lo mismo' : 'La solicitud ' + fila.similar[0] + ' pide lo mismo' }}</div>
                                    </td>
                                    <td><div v-for="proyecto in fila.proyectos" :key="proyecto.bpin"><strong>{{ proyecto.bpin }}</strong> {{ proyecto.nombre }}</div><div class="celda-secundaria">{{ fila.lines.length === 1 ? '1 rubro' : fila.lines.length + ' rubros' }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.available) }}</td>
                                </tr>
                                <tr v-if="!certificadosFiltrados.length">
                                    <td colspan="6" class="text-center">{{ isLoading ? 'Buscando…' : 'Ningún certificado coincide. Pruebe con menos palabras o con otro grupo.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer align-items-center gap-2">
                    <span role="status">{{ textoMarcados }}</span>
                    <button v-if="arrMarcados.length" type="button" class="btn btn-white" @click="arrMarcados = []">Desmarcar</button>
                    <button type="button" class="btn btn-primary" :disabled="isLoading || !arrMarcados.length" @click="agregarCertificados(arrMarcados)">{{ arrMarcados.length > 1 ? 'Agregar ' + arrMarcados.length + ' certificados' : 'Agregar certificado' }}</button>
                </div>
            </div>
        </div>
    </div>
