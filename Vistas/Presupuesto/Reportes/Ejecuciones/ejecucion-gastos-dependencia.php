<?php
/**
 * Presupuesto > Reportes > Ejecución de gastos - por dependencia: los
 * filtros, el resumen y las pestañas de la tabla (por sección y
 * dependencia), las gráficas, las de inversión por sector y las
 * predictivas. Estilos: "Ejecución presupuestal de gastos - General" y
 * "Ejecución de gastos por dependencia" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_dependencia.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p v-if="!objAvisosCerrados.ayuda" class="nota-ayuda nota-ayuda--cerrable">
        <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('ayuda')">×</button>
        Lo apropiado y lo ejecutado de los gastos entre dos fechas, por sección presupuestal y dependencia, con sus gráficas y proyecciones.
        Doble clic en el rubro abre su auxiliar; en disponibilidad, compromisos, obligaciones o pagos, los comprobantes.
        Las filas en amarillo tienen saldo negativo o más compromisos que disponibilidad, más obligaciones que compromisos o más pagos que obligaciones.
    </p>
    <p v-if="arrSinLeer.length && !objAvisosCerrados.sinLeer" class="nota-ayuda nota-ayuda--alerta nota-ayuda--cerrable">
        <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('sinLeer')">×</button>
        No se pudo leer la sección presupuestal {{ arrSinLeer.join(', ') }}: su ejecución no está incluida.
    </p>

    <section class="panel-formulario" :class="{ 'panel-formulario--plegado': !blnFiltros }">
        <header v-show="blnFiltros" class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div v-show="blnFiltros" id="dependencia-filtros" class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <div class="form-control">
                <label class="form-label" for="dependencia-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="dependencia-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="dependencia-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="dependencia-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <span class="form-label">Secciones presupuestales</span>
                <selector-multiple v-model="objFiltros.secciones" :opciones="objOpciones.bases" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Dependencias</span>
                <selector-multiple v-model="objFiltros.dependencias" :opciones="arrDependencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Situación (medio de pago)</span>
                <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                    <button v-for="(nombre, codigo) in medios" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltros.medio_pago == codigo }" @click="objFiltros.medio_pago = codigo">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control">
                <span class="form-label">Tipos de gasto</span>
                <selector-multiple v-model="objFiltros.tipos" :opciones="objOpciones.tipos"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Vigencias del gasto</span>
                <selector-multiple v-model="objFiltros.vigencias_gasto" :opciones="objOpciones.vigencias_gasto" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Clasificadores</span>
                <selector-multiple v-model="objFiltros.clasificadores" :opciones="objOpciones.clasificadores" vacio="Ninguno"></selector-multiple>
                <span class="celda-secundaria">
                    Un clasificador es un catálogo con los rubros que usted elige, para sacar el reporte solo con ellos.
                    Se crean en <a href="<?= URL ?>/presupuesto/herramientas/clasificadores-gastos/buscar" target="_blank" rel="noopener" title="Abrir los clasificadores de gastos en otra pestaña">Herramientas &gt; Clasificadores de gastos</a>.
                </span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-fuentes">
                <span class="form-label">Fuentes <span class="celda-secundaria">(ninguna elegida: todas las de {{ strVigencia }})</span></span>
                <selector-multiple v-model="objFiltros.fuentes" :opciones="objOpciones.fuentes" vacio="Todas las fuentes"></selector-multiple>
            </div>
            <template v-if="blnInversion">
                <div class="form-control">
                    <span class="form-label">Sectores</span>
                    <selector-multiple v-model="objFiltros.sectores" :opciones="objOpciones.sectores"></selector-multiple>
                </div>
                <div class="form-control">
                    <span class="form-label">Programas</span>
                    <selector-multiple v-model="objFiltros.programas" :opciones="arrProgramas"></selector-multiple>
                </div>
                <div class="form-control">
                    <span class="form-label">Productos</span>
                    <selector-multiple v-model="objFiltros.productos" :opciones="arrProductos"></selector-multiple>
                </div>
                <div class="form-control">
                    <span class="form-label">Indicadores</span>
                    <selector-multiple v-model="objFiltros.indicadores" :opciones="arrIndicadores"></selector-multiple>
                </div>
                <div class="form-control">
                    <span class="form-label">Metas</span>
                    <selector-multiple v-model="objFiltros.metas" :opciones="objOpciones.metas" :mostrar-nombre="false" vacio="Todas"></selector-multiple>
                </div>
            </template>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-white" :disabled="blnCargando" @click="limpiar()">Limpiar filtros</button>
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
        <button type="button" class="panel-formulario__plegar" :aria-expanded="blnFiltros" aria-controls="dependencia-filtros" @click="blnFiltros = !blnFiltros">
            <span>{{ blnFiltros ? 'Ocultar filtros' : 'Mostrar filtros' }}</span>
            <svg :class="{ 'panel-formulario__flecha--abierta': blnFiltros }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </section>

    <section v-if="blnGenerado" class="panel-formulario" :class="{ 'panel-formulario--plegado': !blnResumen }">
        <header v-show="blnResumen" class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }}</span>
        </header>
        <div v-show="blnResumen" id="dependencia-resumen" class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Definitivo</span>
                <strong>${{ formato(objTotal.definitivo) }}</strong>
                <span class="celda-secundaria">Inicial ${{ formato(objTotal.inicial) }}</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Compromisos</span>
                <strong>${{ formato(objTotal.compromisos) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.compromisos, objTotal.definitivo) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Obligaciones</span>
                <strong>${{ formato(objTotal.obligacion) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.obligacion, objTotal.definitivo) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Pagos</span>
                <strong>${{ formato(objTotal.pagos) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.pagos, objTotal.definitivo) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Tiempo de respuesta</span>
                <strong>{{ blnCargandoGraficas ? '…' : (intTiempo / 1000).toFixed(1) + ' s' }}</strong>
                <span class="celda-secundaria">{{ objDatos.alertas }} {{ objDatos.alertas == 1 ? 'rubro' : 'rubros' }} en amarillo</span>
            </div>
        </div>
        <button type="button" class="panel-formulario__plegar" :aria-expanded="blnResumen" aria-controls="dependencia-resumen" @click="blnResumen = !blnResumen">
            <span>{{ blnResumen ? 'Ocultar resumen' : 'Mostrar resumen (' + strRango + ')' }}</span>
            <svg :class="{ 'panel-formulario__flecha--abierta': blnResumen }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver la ejecución">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>

        <!-- Tabla -->
        <div v-show="strPestana == 'tabla'">
            <div class="captura-ingresos__herramientas ejecucion-gastos__herramientas">
                <div class="form-control">
                    <label class="form-label" for="dependencia-buscar">Buscar</label>
                    <input id="dependencia-buscar" type="search" v-model="strBuscar" placeholder="Rubro, nombre, proyecto o fuente">
                </div>
                <div class="form-control">
                    <span class="form-label">Mostrar</span>
                    <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                        <button v-for="(nombre, codigo) in clases" :key="codigo" type="button" role="radio" :aria-checked="strClase == codigo"
                            :class="{ 'segmentado--activo': strClase == codigo }" @click="strClase = codigo">{{ nombre }}</button>
                    </div>
                </div>
                <div class="form-control">
                    <span class="form-label">Filas</span>
                    <div class="segmentado" role="radiogroup" aria-label="Filas">
                        <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                            :class="{ 'segmentado--activo': strVista == codigo }" @click="strVista = codigo">{{ nombre }}</button>
                    </div>
                </div>
            </div>
            <div class="ejecucion-gastos__contenedor">
                <table class="table fw-normal ejecucion-gastos__tabla">
                    <thead>
                        <tr>
                            <th>Rubro</th>
                            <th>Descripción</th>
                            <th v-for="columna in columnas" :key="columna.clave" class="text-right">{{ columna.nombre }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="fila in filasTabla" :key="fila.clave">
                            <tr v-if="fila.grupo == 'encabezado'" class="ejecucion-dependencia__grupo">
                                <td :colspan="2 + columnas.length">{{ fila.nombre }}</td>
                            </tr>
                            <tr v-else-if="fila.grupo == 'total'" class="ejecucion-dependencia__total">
                                <td></td>
                                <td>{{ fila.nombre }}</td>
                                <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap">{{ celda(fila, columna) }}</td>
                            </tr>
                            <tr v-else :class="[fila.tipo == 'A' ? 'ejecucion-gastos__mayor ejecucion-gastos__mayor--' + fila.nivel : '', { 'ejecucion-gastos__alerta': fila.alerta }]">
                                <td class="text-nowrap" :style="{ paddingLeft: (0.5 + fila.profundidad * 0.6) + 'rem' }"
                                    :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'C' }" :title="fila.tipo == 'C' ? 'Doble clic: auxiliar del rubro' : ''"
                                    @dblclick="auxiliarRubro(fila)">{{ fila.codigo }}</td>
                                <td>{{ fila.nombre }}</td>
                                <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap"
                                    :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'C' && columna.comprobante, 'text-danger': fila.valores[columna.clave] < 0 }"
                                    :title="fila.tipo == 'C' && columna.comprobante ? 'Doble clic: comprobantes' : ''"
                                    @dblclick="columna.comprobante && auxiliarComprobantes(fila, columna.comprobante)">{{ celda(fila, columna) }}</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p v-if="blnCargando" class="text-center">Cargando…</p>
                <div v-else-if="!intRubros" class="panel-formulario__vacio">
                    <strong>Sin rubros</strong>
                    <span>No hay presupuesto ni movimientos de gastos con estos filtros, o ninguno coincide con la búsqueda.</span>
                </div>
            </div>
        </div>

        <p v-if="strPestana != 'tabla' && blnCargandoGraficas" class="text-center">Armando las gráficas…</p>

        <!-- Gráficas -->
        <div v-if="strPestana == 'graficas' && graficas" class="ejecucion-dependencia__graficas">
            <figure><figcaption>Ejecución del periodo</figcaption><grafica :config="graficas.resumen"></grafica></figure>
            <figure><figcaption>Ejecución por mes</figcaption><grafica :config="graficas.mensual"></grafica></figure>
            <figure><figcaption>Comprometido y por comprometer</figcaption><grafica :config="graficas.comprometido"></grafica></figure>
            <figure><figcaption>Obligado y por obligar</figcaption><grafica :config="graficas.obligado"></grafica></figure>
            <figure class="ejecucion-dependencia__ancha"><figcaption>Tendencia acumulada</figcaption><grafica :config="graficas.acumulada"></grafica></figure>
            <figure><figcaption>Compromisos por mes</figcaption><grafica :config="graficas.compromisos"></grafica></figure>
            <figure><figcaption>Obligaciones por mes</figcaption><grafica :config="graficas.obligaciones"></grafica></figure>
            <figure><figcaption>Pagos por mes</figcaption><grafica :config="graficas.pagos"></grafica></figure>
            <figure><figcaption>Ritmo de pagos</figcaption><grafica :config="graficas.ritmo"></grafica></figure>
            <figure><figcaption>Compromisos por ejecutar sobre el definitivo</figcaption><grafica :config="graficas.reserva"></grafica></figure>
            <figure><figcaption>Adiciones y reducciones por mes</figcaption><grafica :config="graficas.modificaciones"></grafica></figure>
        </div>

        <!-- Gráficas de inversión -->
        <div v-if="strPestana == 'inversion'">
            <div v-if="!objDatos.sectores.length" class="panel-formulario__vacio">
                <strong>Sin inversión</strong>
                <span>No hay rubros de inversión con estos filtros.</span>
            </div>
            <div v-else class="ejecucion-dependencia__graficas">
                <figure class="ejecucion-dependencia__ancha"><figcaption>Ejecución por sector</figcaption><grafica :config="graficasSectores.barras" :alto="360"></grafica></figure>
                <figure class="ejecucion-dependencia__ancha"><figcaption>Tendencia entre sectores</figcaption><grafica :config="graficasSectores.lineas" :alto="360"></grafica></figure>
                <figure class="ejecucion-dependencia__ancha">
                    <figcaption>
                        Sector
                        <select v-model="strSector" aria-label="Sector">
                            <option v-for="sector in objDatos.sectores" :key="sector.codigo" :value="sector.codigo">{{ sector.codigo }} - {{ sector.nombre }}</option>
                        </select>
                    </figcaption>
                    <grafica v-if="graficaSector" :config="graficaSector"></grafica>
                </figure>
            </div>
        </div>

        <!-- Predictivas -->
        <div v-if="strPestana == 'predictivas' && predicciones">
            <p v-if="!objAvisosCerrados.predicciones" class="nota-ayuda nota-ayuda--cerrable">
                <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('predicciones')">×</button>
                Proyecciones a diciembre de {{ predicciones.vigencia }} por regresión lineal sobre los meses completos
                <template v-if="predicciones.ultimo_mes">(enero a {{ ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'][predicciones.ultimo_mes] }}).</template>
                <template v-else>: el año aún no tiene un mes completo.</template>
            </p>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra">
                    <span>Pagos pendientes al cierre</span>
                    <strong>{{ predicciones.pagos_pendientes ? '$' + formato(predicciones.pagos_pendientes.pagos_pendientes) : 'No disponible' }}</strong>
                    <span v-if="predicciones.pagos_pendientes" class="celda-secundaria">Obligaciones proyectadas ${{ formato(predicciones.pagos_pendientes.total_obligaciones_proyectadas) }}</span>
                </div>
                <div class="resumen-modificacion__cifra">
                    <span>Saldo por disponer al cierre</span>
                    <strong>{{ predicciones.disponibilidad ? '$' + formato(predicciones.disponibilidad.saldo_por_apropiar_proyectado) : 'No disponible' }}</strong>
                    <span v-if="predicciones.disponibilidad" class="celda-secundaria">Fuentes 1.2.1.0.00 y 1.2.4.3.03</span>
                </div>
            </div>
            <div class="ejecucion-dependencia__graficas">
                <figure class="ejecucion-dependencia__ancha"><figcaption>Meses críticos</figcaption><grafica :config="graficas.mesesCriticos" :alto="340"></grafica></figure>
                <figure v-if="predicciones.agotamiento.some((fila) => fila.disponible)"><figcaption>Meses para agotar el saldo por fuente</figcaption><grafica :config="graficas.agotamiento"></grafica></figure>
                <figure v-if="predicciones.desequilibrio.length"><figcaption>Brecha entre recaudo y compromisos al cierre</figcaption><grafica :config="graficas.desequilibrio"></grafica></figure>
                <figure v-if="predicciones.escenarios_reduccion.length"><figcaption>Balance si el recaudo baja</figcaption><grafica :config="graficas.reduccion"></grafica></figure>
                <figure v-if="predicciones.escenarios_aumento.length"><figcaption>Balance si el recaudo sube</figcaption><grafica :config="graficas.aumento"></grafica></figure>
                <figure v-if="predicciones.anomalias.length" class="ejecucion-dependencia__ancha"><figcaption>Anomalías (puntaje z)</figcaption><grafica :config="graficas.anomalias" :alto="Math.max(240, predicciones.anomalias.length * 22)"></grafica></figure>
            </div>

            <h3 class="ejecucion-dependencia__subtitulo">Riesgo de no ejecutar por fuente</h3>
            <div class="ejecucion-gastos__contenedor">
                <table class="table fw-normal ejecucion-gastos__tabla">
                    <thead><tr><th>Fuente</th><th>Nombre</th><th class="text-right">Definitivo</th><th class="text-right">Comprometido</th><th class="text-right">Proyectado a diciembre</th><th class="text-right">Saldo proyectado</th><th class="text-right">% proyectado</th><th>Riesgo</th></tr></thead>
                    <tbody>
                        <tr v-for="fila in predicciones.tendencia" :key="fila.codigo">
                            <td>{{ fila.codigo }}</td><td>{{ fila.nombre }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.definitivo) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.compromisos_actuales) }}</td>
                            <td class="text-right text-nowrap">{{ fila.disponible ? formato(fila.compromiso_proyectado) : '—' }}</td>
                            <td class="text-right text-nowrap">{{ fila.disponible ? formato(fila.saldo_proyectado) : '—' }}</td>
                            <td class="text-right text-nowrap">{{ fila.disponible ? fila.porcentaje_proyectado + ' %' : '—' }}</td>
                            <td :class="'ejecucion-dependencia__riesgo--' + fila.riesgo.toLowerCase().replace(' ', '-')">{{ fila.riesgo }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3 class="ejecucion-dependencia__subtitulo">Cuentas que necesitan traslado</h3>
            <p v-if="!predicciones.traslados.length" class="celda-secundaria">Ninguna cuenta de funcionamiento se queda sin saldo con lo proyectado.</p>
            <div v-else class="ejecucion-gastos__contenedor">
                <table class="table fw-normal ejecucion-gastos__tabla">
                    <thead><tr><th>Cuenta</th><th>Nombre</th><th class="text-right">Definitivo</th><th class="text-right">Comprometido</th><th class="text-right">Proyectado</th><th class="text-right">Saldo proyectado</th></tr></thead>
                    <tbody>
                        <tr v-for="fila in predicciones.traslados" :key="fila.codigo" class="ejecucion-gastos__alerta">
                            <td>{{ fila.codigo }}</td><td>{{ fila.nombre }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.definitivo) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.compromisos_actuales) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.compromiso_proyectado) }}</td>
                            <td class="text-right text-nowrap text-danger">{{ formato(fila.saldo_proyectado) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3 class="ejecucion-dependencia__subtitulo">Posibles retrasos de pagos</h3>
            <p v-if="!predicciones.retrasos.length" class="celda-secundaria">Ninguna fuente tiene cuatro meses de obligaciones y de pagos para proyectar.</p>
            <div v-else class="ejecucion-gastos__contenedor">
                <table class="table fw-normal ejecucion-gastos__tabla">
                    <thead><tr><th>Fuente</th><th>Nombre</th><th class="text-right">Obligaciones</th><th class="text-right">Pagos</th><th class="text-right">Brecha actual</th><th class="text-right">Brecha proyectada</th><th>Alerta</th></tr></thead>
                    <tbody>
                        <tr v-for="fila in predicciones.retrasos" :key="fila.codigo" :class="{ 'ejecucion-gastos__alerta': fila.brecha_proyectada > 0 }">
                            <td>{{ fila.codigo }}</td><td>{{ fila.nombre }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.obligaciones_actuales) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.pagos_actuales) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.brecha_actual) }}</td>
                            <td class="text-right text-nowrap">{{ formato(fila.brecha_proyectada) }}</td>
                            <td>{{ fila.necesidad }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
