<?php
/**
 * El proyecto completo, para leer: cuánto vale y por año, sus datos, y las
 * fuentes y actividades de cada indicador. Es el paso Revisar y la ficha de
 * solo consulta de Ver.
 *
 * @var array<string, mixed> $data  editable
 */
?>
            <p v-for="aviso in avisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta">{{ aviso }}</p>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2><?= $data['editable'] ? "{{ intConsecutivo > 0 && !hayCambios ? 'Datos del proyecto' : 'Lo que va a guardar' }}" : 'Datos del proyecto' ?></h2></header>
                <div class="neto-pagar">
                    <div class="neto-pagar__valor">
                        <span class="neto-pagar__titulo">Valor vigente</span>
                        <strong>{{ dinero(total) }}</strong>
                    </div>
                    <dl class="neto-pagar__cuenta">
                        <div v-for="parte in partesConValor" :key="parte.campo"><dt>{{ parte.nombre }}</dt><dd>{{ parte.signo < 0 ? '−' : '' }}{{ dinero(totalParte(parte.campo)) }}</dd></div>
                        <div v-for="anio in totalesPorAnio" :key="anio.vigencia"><dt>Año {{ anio.vigencia }}</dt><dd>{{ dinero(anio.valor) }}</dd></div>
                    </dl>
                </div>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Proyecto</dt><dd>{{ strObjeto || '—' }}</dd></div>
                    <div><dt>BPIN</dt><dd>{{ strBpin || '—' }}</dd></div>
                    <div><dt>Fecha de registro</dt><dd>{{ dmy(strFecha) || '—' }}</dd></div>
                    <div><dt>Estado del proyecto</dt><dd>{{ nombreDe(arrViabilidades, strViabilidad) || strViabilidad || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Plan de desarrollo</dt><dd>{{ objPlan ? objPlan.nombre + ' (' + objPlan.desde + ' - ' + objPlan.hasta + ')' : '—' }}</dd></div>
                    <template v-if="objPrograma">
                        <div class="datos-rubro__completo"><dt>Sector</dt><dd>{{ codigoNombre(objPrograma.sector, objPrograma.nombre_sector) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Programa</dt><dd>{{ codigoNombre(objPrograma.codigo, objPrograma.nombre) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Subprograma</dt><dd>{{ codigoNombre(objPrograma.subprograma, objPrograma.nombre_subprograma) }}</dd></div>
                    </template>
                    <div class="datos-rubro__completo"><dt>Sección y dependencia</dt><dd>{{ codigoNombre(strSeccion, nombreDe(arrSecciones, strSeccion)) || '—' }} / {{ codigoNombre(strDependencia, nombreDe(arrDependencias, strDependencia)) || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Responsable</dt><dd>{{ nombreDe(arrAreas, strResponsable) || '—' }}</dd></div>
                    <div v-if="objInscripcion"><dt>Inscripción</dt><dd><a :href="urlInscripcion" title="Abrir la inscripción">{{ objInscripcion.id }} de {{ objInscripcion.vigencia }}</a></dd></div>
                </dl>
            </section>
            <section v-for="indicador in indicadoresUsados" :key="indicador.codigo" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>{{ indicador.codigo }} - {{ indicador.nombre }}</h2>
                    <span class="panel-formulario__contador">{{ dinero(totalDe(recursosDe(indicador))) }}</span>
                </header>
                <div v-if="recursosDe(indicador).length" class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Año</th>
                                <th>Meta</th>
                                <th>Fuente</th>
                                <th v-for="parte in partesConValor" :key="parte.campo" style="width: 1%">{{ parte.nombre }}</th>
                                <th style="width: 1%">Valor vigente</th>
                                <th v-if="intConsecutivo" style="width: 1%">Certificado</th>
                            </tr>
                        </thead>
                        <tbody v-for="meta in indicador.metas" :key="meta.codigo">
                            <tr v-for="recurso in meta.recursos" :key="recurso.id">
                                <td class="text-center">{{ recurso.vigencia }}</td>
                                <td>{{ meta.codigo }}<div class="celda-secundaria">{{ meta.nombre }}</div></td>
                                <td>{{ recurso.fuente }} · {{ recurso.medio_pago }}<div class="celda-secundaria">{{ recurso.nombre_fuente }}</div>
                                    <div v-for="(cambio, n) in modificacionesDe(recurso)" :key="n" class="celda-secundaria"><a :href="'<?= URL ?>/planeacion/procesos/modificacion-proyecto/ver/' + cambio.tipo + '/' + cambio.acto">{{ cambio.nombre }}</a>: {{ nombreParte(cambio.columna) }} de {{ dinero(cambio.valor) }}</div>
                                </td>
                                <td v-for="parte in partesConValor" :key="parte.campo" class="text-right text-nowrap">{{ dinero(valorParte(recurso, parte.campo)) }}</td>
                                <td class="text-right text-nowrap fw-bold">{{ dinero(vigente(recurso)) }}</td>
                                <td v-if="intConsecutivo" class="text-right text-nowrap" :class="{ 'text-danger': excedeCertificado(recurso) }">{{ dinero(recurso.certificado) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="indicador.actividades.length"><span class="celda-secundaria">Actividades</span><div v-for="(actividad, k) in indicador.actividades" :key="k">{{ k + 1 }}. {{ actividad.descripcion }}</div></div>
                <p v-else class="celda-secundaria m-0">Sin actividades.</p>
            </section>
