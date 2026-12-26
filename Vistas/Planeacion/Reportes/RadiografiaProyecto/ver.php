<?php
/**
 * Planeación > Reportes > Radiografía de un proyecto: qué no cuadra y dónde se
 * arregla, sus recursos, modificaciones, solicitudes, documentos de ejecución y
 * datos de Planeación. Datos y métodos:
 * assets/js/Planeacion/Reportes/radiografia_proyecto_ver.js.
 *
 * @var array<string, mixed> $data  bpin y vigencia
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Planeación › Reportes',
    'listo' => 'objProyecto',
    'estado' => ['texto' => 'objProyecto.nombre_estado', 'clase' => 'clases[objProyecto.estado]'],
    'datos' => ['BPIN' => 'objProyecto.bpin', 'Vigencia' => 'objProyecto.vigencia', 'Banco de proyectos' => 'dinero(objTotales.proyectado)', 'Presupuesto definitivo' => 'dinero(objTotales.definitivo)', 'Disponible para solicitar' => 'dinero(objTotales.disponible)'],
];
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$rubro = '<td>{{ fila.indicador }}<div class="celda-secundaria">{{ nombresIndicador[fila.indicador] }}</div></td><td>{{ fila.fuente }} ({{ fila.medio_pago }})<div class="celda-secundaria">{{ nombresFuente[fila.fuente] }}</div></td>';
?>
    <input type="hidden" ref="bpin" value="<?= $html($data['bpin']) ?>">
    <input type="hidden" ref="vigencia" value="<?= $html($data['vigencia']) ?>">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>

    <template v-if="objProyecto">
        <div class="barra-estado"><p class="nota-ayuda nota-ayuda--en-linea"><strong>{{ objProyecto.nombre || 'Sin nombre' }}</strong>. Solo consulta: los botones de Diagnóstico abren, en otra pestaña, la pantalla donde se corrige.</p></div>
        <div class="pasos-proceso pasos-proceso--en-linea pasos-proceso--pestanas" role="tablist" aria-label="Secciones de la radiografía" @keydown="moverPestana($event)">
            <button v-for="pestana in pestanas" :id="'pestana-' + pestana.clave" :key="pestana.clave" type="button" role="tab" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--actual': strPestana === pestana.clave }" :aria-selected="String(strPestana === pestana.clave)" aria-controls="seccion" :tabindex="strPestana === pestana.clave ? 0 : -1" @click="elegirPestana(pestana.clave)">
                <span class="pasos-proceso__numero" :class="pestana.color" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path :d="pestana.icono" /></svg></span>
                <span class="pasos-proceso__texto"><strong>{{ pestana.nombre }}</strong><span class="pasos-proceso__resumen" :title="pestana.resumen">{{ pestana.resumen }}</span></span>
            </button>
        </div>
    </template>
    <div v-else class="panel-formulario__vacio"><strong>{{ isLoading ? 'Cargando…' : strError }}</strong></div>

<div v-if="objProyecto" id="seccion" ref="seccion" class="page-scroll-body" role="tabpanel" :aria-labelledby="'pestana-' + strPestana">
<div class="pantalla-paneles">
    <template v-if="strPestana === 'diagnostico'">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado"><h2>De lo proyectado a lo pagado</h2></header>
            <dl class="datos-rubro">
                <div v-for="cifra in cifras" :key="cifra.nombre" :title="cifra.ayuda"><dt>{{ cifra.nombre }}</dt><dd class="fw-bold" :class="{ 'text-danger': cifra.error }">{{ dinero(cifra.valor) }}</dd></div>
            </dl>
            <p v-if="objTotales.descuadre > Math.abs(objTotales.diferencia)" class="nota-ayuda">La diferencia total es {{ dinero(objTotales.diferencia) }}, pero sumando recurso por recurso hay {{ dinero(objTotales.descuadre) }} sin cuadrar: lo que sobra en unos tapa lo que falta en otros.</p>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado"><h2>Qué hay que revisar <span class="panel-formulario__contador">{{ arrHallazgos.length }}</span></h2></header>
            <div v-if="!arrHallazgos.length" class="panel-formulario__vacio"><strong>Todo cuadra</strong><span>El banco y Presupuesto tienen lo mismo en cada recurso, y no hay nada pendiente.</span></div>
            <div v-else class="overflow-auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center"><th>Qué pasa</th><th style="width: 1%">Valor</th><th>Por qué</th><th>Cómo se arregla</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(hallazgo, indice) in arrHallazgos" :key="indice">
                            <td><span class="badge" :class="niveles[hallazgo.nivel]">{{ hallazgo.nombre_nivel }}</span><div class="fw-bold">{{ hallazgo.titulo }}</div><div class="celda-secundaria">{{ hallazgo.rubro }}</div></td>
                            <td class="text-right text-nowrap">{{ hallazgo.valor ? dinero(hallazgo.valor) : '—' }}</td>
                            <td>{{ hallazgo.porque }}</td>
                            <td>
                                {{ hallazgo.solucion }}
                                <div v-if="hallazgo.enlaces.length" class="d-flex flex-wrap gap-1 mt-2"><a v-for="enlace in hallazgo.enlaces" :key="enlace.url" class="btn btn-primary btn-sm" :href="enlace.url" target="_blank" rel="noopener">{{ enlace.texto }}</a></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado"><h2>Cómo debería funcionar</h2></header>
            <ol class="m-0">
                <li>Planeación registra el proyecto en el banco, con sus recursos por indicador, meta y fuente, y lo inscribe.</li>
                <li>Presupuesto carga esos mismos recursos con el mismo BPIN, dependencia, indicador, fuente y medio de pago. El banco y el definitivo quedan iguales.</li>
                <li>Si algo cambia, Planeación hace la modificación al proyecto y Presupuesto la registra enlazada a ese acto. El valor del banco no se actualiza solo: Planeación lo cambia a mano.</li>
                <li>Se hace la solicitud y se certifica. El certificado aparta el presupuesto; la solicitud sola, no.</li>
                <li>Con el certificado se expide el CDP y después van el RP, la obligación y el pago. Cada uno es igual o menor que el anterior.</li>
            </ol>
            <p class="nota-ayuda">Disponible para solicitar = presupuesto definitivo − el mayor entre lo certificado y los CDP + las modificaciones de Planeación que Presupuesto no ha registrado. Para certificar no cuentan esas modificaciones. El total suma solo los recursos del banco con saldo a favor.</p>
        </section>
    </template>

    <section v-if="strPestana === 'recursos'" class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Recursos <span class="panel-formulario__contador">{{ arrRubros.length }}</span></h2></header>
        <div v-if="!arrRubros.length" class="panel-formulario__vacio"><strong>No tiene recursos en esta vigencia</strong></div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center"><th>Recurso</th><th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th></tr>
                </thead>
                <tbody>
                    <tr v-for="fila in arrRubros" :key="fila.llave">
                        <td :title="fila.metas.join('\n')">
                            <strong>{{ fila.indicador }}</strong> · {{ fila.fuente }} ({{ fila.medio_pago }})
                            <div class="celda-secundaria">{{ fila.nombre_indicador }}</div>
                            <div class="celda-secundaria">{{ fila.nombre_fuente }}</div>
                        </td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap" :class="{ 'text-danger': columna.campo === 'diferencia' ? fila.diferencia !== 0 : fila[columna.campo] < 0 }">{{ fila[columna.campo] === null ? 'No está' : dinero(fila[columna.campo]) }}</td>
                    </tr>
                </tbody>
                <tfoot><tr class="bg-secondary fw-bold"><td class="text-right">Total</td><td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotales[columna.campo]) }}</td></tr></tfoot>
            </table>
        </div>
    </section>

    <template v-if="strPestana === 'modificaciones'">
        <section v-for="grupo in modificacionesPorOrigen" :key="grupo.nombre" class="panel-formulario">
            <header class="panel-formulario__encabezado"><h2>{{ grupo.nombre }} <span class="panel-formulario__contador">{{ grupo.filas.length }}</span></h2></header>
            <div v-if="!grupo.filas.length" class="panel-formulario__vacio"><strong>No tiene modificaciones</strong></div>
            <div v-else class="overflow-auto">
                <table class="table fw-normal">
                    <thead><tr class="text-center"><th style="width: 1%">Fecha</th><th>Acto</th><th style="width: 1%">Movimiento</th><th>Indicador</th><th>Fuente</th><th style="width: 1%">Valor</th><th style="width: 1%">Estado</th></tr></thead>
                    <tbody>
                        <tr v-for="(fila, indice) in grupo.filas" :key="indice">
                            <td class="text-nowrap">{{ dmy(fila.fecha) }}</td>
                            <td><a v-if="fila.enlace" :href="fila.enlace.url" target="_blank" rel="noopener">{{ fila.acto }}</a><template v-else>{{ fila.acto }}</template><div class="celda-secundaria">{{ fila.descripcion }}</div></td>
                            <td class="text-center">{{ fila.nombre }}</td>
                            <?= $rubro ?>

                            <td class="text-right text-nowrap" :class="{ 'text-danger': fila.movimiento < 0 }">{{ dinero(fila.movimiento) }}</td>
                            <td class="text-center"><span class="badge" :class="fila.estado === 'F' ? 'badge-success' : 'badge-warning'">{{ fila.nombre_estado }}</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </template>

    <section v-if="strPestana === 'solicitudes'" class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Solicitudes y certificados <span class="panel-formulario__contador">{{ arrSolicitudes.length }}</span></h2></header>
        <div v-if="!arrSolicitudes.length" class="panel-formulario__vacio"><strong>No tiene solicitudes en esta vigencia</strong></div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal">
                <thead><tr class="text-center"><th style="width: 1%">Solicitud</th><th style="width: 1%">Fecha</th><th style="width: 1%">Vence</th><th>Objeto</th><th style="width: 1%" title="Solo lo de este proyecto">Valor</th><th style="width: 1%">Estado</th><th style="width: 1%">Certificado</th></tr></thead>
                <tbody>
                    <tr v-for="fila in arrSolicitudes" :key="fila.numero">
                        <td class="text-center"><a v-if="fila.enlace" :href="fila.enlace.url" target="_blank" rel="noopener">{{ fila.numero }}</a><template v-else>{{ fila.numero }}</template></td>
                        <td class="text-nowrap">{{ dmy(fila.fecha) }}</td>
                        <td class="text-nowrap">{{ dmy(fila.vencimiento) }}</td>
                        <td>{{ fila.objeto }}<div class="celda-secundaria">{{ fila.area }}</div></td>
                        <td class="text-right text-nowrap">{{ dinero(fila.valor) }}</td>
                        <td class="text-center"><span class="badge" :class="claseEstado(fila.estado)">{{ fila.nombre_estado }}</span></td>
                        <td class="text-center text-nowrap">
                            <template v-if="fila.certificado"><a v-if="fila.enlace_certificado" :href="fila.enlace_certificado.url" target="_blank" rel="noopener">{{ fila.certificado }}</a><template v-else>{{ fila.certificado }}</template><div class="celda-secundaria">{{ dmy(fila.fecha_certificado) }}</div></template>
                            <template v-else-if="!fila.anulados.length">—</template>
                            <div v-if="fila.anulados.length" class="celda-secundaria">Anulado: {{ fila.anulados.join(', ') }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section v-if="strPestana === 'ejecucion'" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Documentos de ejecución <span class="panel-formulario__contador">{{ documentosFiltrados.length }}</span></h2>
            <div v-if="arrDocumentos" class="segmentado" role="radiogroup" aria-label="Clase de documento">
                <button type="button" role="radio" :aria-checked="String(strClase === '')" :class="{ 'segmentado--activo': strClase === '' }" @click="strClase = ''">Todos</button>
                <button v-for="clase in clasesDocumento" :key="clase" type="button" role="radio" :aria-checked="String(strClase === clase)" :class="{ 'segmentado--activo': strClase === clase }" @click="strClase = clase">{{ clase }}</button>
            </div>
        </header>
        <div v-if="!documentosFiltrados.length" class="panel-formulario__vacio"><strong>{{ strDocumentos || 'No tiene documentos de ejecución' }}</strong></div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal">
                <thead><tr class="text-center"><th style="width: 1%">Documento</th><th style="width: 1%">Fecha</th><th>Objeto</th><th>Fuentes</th><th style="width: 1%">CDP</th><th style="width: 1%">RP</th><th style="width: 1%" title="Solo lo de este proyecto, sin lo reversado">Valor</th><th style="width: 1%">Reversado</th></tr></thead>
                <tbody>
                    <tr v-for="fila in documentosFiltrados" :key="fila.clase + fila.numero">
                        <td class="text-nowrap">{{ fila.clase }} <a v-if="fila.enlace" :href="fila.enlace.url" target="_blank" rel="noopener">{{ fila.numero }}</a><template v-else>{{ fila.numero }}</template></td>
                        <td class="text-nowrap">{{ fila.fecha }}</td>
                        <td>{{ fila.objeto }}</td>
                        <td>{{ fila.fuentes.join(', ') }}</td>
                        <td class="text-center"><span :title="fila.cdps.join(', ')">{{ fila.clase === 'CDP' ? '' : algunos(fila.cdps) }}</span></td>
                        <td class="text-center"><span :title="fila.rps.join(', ')">{{ fila.clase === 'RP' ? '' : algunos(fila.rps) }}</span></td>
                        <td class="text-right text-nowrap">{{ dinero(fila.valor) }}</td>
                        <td class="text-right text-nowrap">{{ fila.reversado ? dinero(fila.reversado) : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <template v-if="strPestana === 'planeacion'">
        <section v-if="!objFicha" class="panel-formulario"><div class="panel-formulario__vacio"><strong>El proyecto no está en el banco de proyectos</strong></div></section>
        <template v-else>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Banco de proyectos</h2><a v-if="objProyecto.enlace" class="btn btn-primary" :href="objProyecto.enlace.url" target="_blank" rel="noopener">{{ objProyecto.enlace.texto }}</a></header>
                <dl class="datos-rubro">
                    <div v-for="(valor, rotulo) in datosFicha" :key="rotulo"><dt>{{ rotulo }}</dt><dd :title="valor">{{ valor || '—' }}</dd></div>
                </dl>
                <p v-for="inscripcion in objFicha.inscripciones" :key="inscripcion.numero" class="m-0">Inscripción {{ inscripcion.numero }} del {{ dmy(inscripcion.fecha) }}, vigencia {{ inscripcion.vigencia }}, por {{ dinero(inscripcion.valor) }} <span class="badge" :class="inscripcion.vigente ? 'badge-success' : 'badge-danger'">{{ inscripcion.vigente ? 'Activa' : 'Anulada' }}</span></p>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Metas del plan <span class="panel-formulario__contador">{{ objFicha.metas.length }}</span></h2></header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead><tr class="text-center"><th>Meta</th><th>Indicador</th><th style="width: 1%">Programado en {{ objProyecto.vigencia }}</th><th style="width: 1%">Valor en el banco</th></tr></thead>
                        <tbody>
                            <tr v-for="meta in objFicha.metas" :key="meta.indicador + meta.codigo">
                                <td>{{ meta.codigo }}<div class="celda-secundaria">{{ meta.nombre }}</div></td>
                                <td>{{ meta.indicador }}<div class="celda-secundaria">{{ meta.nombre_indicador }}</div></td>
                                <td class="text-center">{{ meta.programada === null ? 'No está en el plan' : meta.programada }}<div class="celda-secundaria">{{ meta.unidad }}</div></td>
                                <td class="text-right text-nowrap">{{ dinero(meta.valor) }}</td>
                            </tr>
                            <tr v-if="!objFicha.metas.length"><td colspan="4" class="text-center">No tiene recursos en el banco para esta vigencia.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Actividades <span class="panel-formulario__contador">{{ objFicha.actividades.length }}</span></h2></header>
                <div v-if="!objFicha.actividades.length" class="panel-formulario__vacio"><strong>No tiene actividades</strong></div>
                <p v-for="(actividad, indice) in objFicha.actividades" :key="indice" class="m-0"><strong>{{ actividad.indicador }}</strong> {{ actividad.descripcion }}</p>
            </section>
        </template>
    </template>
</div>
</div>
<?php footerAdmin($data); ?>
