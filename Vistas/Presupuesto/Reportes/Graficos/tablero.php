<?php
/**
 * Presupuesto > Reportes > Graficos: el tablero presupuestal, en cinco
 * pestañas (resumen, ingresos, gastos, equilibrio y cierre). Estilos: los de
 * las ejecuciones y "Tablero presupuestal" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Graficos/tablero.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p v-if="objDatos?.sin_leer.length" class="nota-ayuda">No se pudieron leer estas bases de la red, y sus valores no están incluidos: {{ objDatos.sin_leer.join(', ') }}.</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
            <span v-if="objDatos" class="panel-formulario__etiqueta">{{ objDatos.rango }}</span>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros tablero-ppto__filtros">
            <div class="form-control">
                <label class="form-label" for="tablero-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="tablero-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="tablero-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="tablero-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <span class="form-label">Dependencia</span>
                <selector-multiple v-model="objFiltros.dependencias" :opciones="arrDependencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Vigencia del gasto</span>
                <selector-multiple v-model="objFiltros.vigencias_gasto" :opciones="arrVigencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Fuentes</span>
                <selector-multiple v-model="objFiltros.fuentes" :opciones="arrFuentes" vacio="Todas"></selector-multiple>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
    </section>

    <section v-if="!objDatos" class="panel-formulario">
        <div class="panel-formulario__vacio"><strong>{{ blnCargando ? 'Cargando…' : 'Aún no hay datos' }}</strong></div>
    </section>
    <section v-else class="panel-formulario">
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div v-for="cifra in cifras" :key="cifra.nombre" class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': cifra.valor < 0 }" :title="pesos(cifra.valor)">
                <span>{{ cifra.nombre }}</span>
                <strong>{{ millones(cifra.valor) }}</strong>
                <span class="celda-secundaria">{{ cifra.detalle }}</span>
            </div>
        </div>

        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Parte del tablero">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>

        <div v-if="strPestana == 'resumen'" class="ejecucion-dependencia__graficas">
            <ficha-grafica titulo="Del presupuesto al pago" ayuda="Cuánto del presupuesto definitivo llegó a cada paso. Clic en una barra abre su reporte." :config="graficaEmbudo"></ficha-grafica>
            <ficha-grafica titulo="Recaudo, compromisos y pagos" ayuda="Lo acumulado al final de cada mes." :config="graficaAcumulado"></ficha-grafica>
            <figure class="ejecucion-dependencia__ancha">
                <figcaption>Alertas</figcaption>
                <div v-if="!objDatos.alertas.length" class="panel-formulario__vacio"><strong>Sin alertas</strong><span>Nada pide atención con estos filtros.</span></div>
                <ul v-else class="tablero-ppto__alertas">
                    <li v-for="aviso in objDatos.alertas" :key="aviso.clave" class="tablero-ppto__alerta" :class="'tablero-ppto__alerta--' + aviso.nivel">
                        <span class="tablero-ppto__nivel">{{ aviso.nivel == 'grave' ? '▲ Grave' : '● Atención' }}</span>
                        <div>
                            <strong>{{ aviso.titulo }}</strong>
                            <span class="celda-secundaria">{{ aviso.detalle }}</span>
                        </div>
                        <div class="tablero-ppto__valor">
                            <strong :title="pesos(aviso.valor)">{{ millones(aviso.valor) }}</strong>
                            <span class="celda-secundaria">{{ aviso.cantidad }} {{ aviso.cantidad == 1 ? 'caso' : 'casos' }}</span>
                        </div>
                        <div class="tablero-ppto__botones">
                            <button v-if="aviso.pestana" type="button" class="btn btn-secondary btn-sm" @click="verAlerta(aviso)">Ver detalle</button>
                            <button v-if="arrReportes.includes(aviso.reporte)" type="button" class="btn btn-secondary btn-sm" @click="abrirAlerta(aviso)">Abrir reporte</button>
                        </div>
                    </li>
                </ul>
            </figure>
            <ficha-tabla titulo="Movimiento de cada mes" ayuda="Lo de cada mes por separado. Un valor negativo es una reversión de algo expedido en un mes anterior." :columnas="columnas.meses" :filas="filasMeses"></ficha-tabla>
        </div>

        <div v-else-if="strPestana == 'ingresos'" class="ejecucion-dependencia__graficas">
            <ficha-grafica ancha titulo="Meta y recaudo por fuente" :ayuda="'Primero, las fuentes a las que más les falta por recaudar. ' + notaFuentes" :config="graficaMeta"></ficha-grafica>
            <ficha-grafica v-if="objHistorico" ancha titulo="Recaudo de cada mes frente a años anteriores" ayuda="Los años anteriores van hasta diciembre, para ver lo que suele entrar en los meses que faltan." :config="graficaRecaudos"></ficha-grafica>
            <ficha-tabla titulo="Recaudo por concepto" ayuda="Lo compara con el recaudo de los mismos días del año anterior." buscar="Cuenta o concepto" :columnas="columnas.ingresos" :filas="objDatos.tablas.ingresos"></ficha-tabla>
        </div>

        <div v-else-if="strPestana == 'gastos'" class="ejecucion-dependencia__graficas">
            <ficha-grafica ancha :titulo="strAvance == 'sectores' ? 'Avance por sector' : 'Avance por dependencia'" :ayuda="'Porcentaje de su presupuesto definitivo, que va debajo de cada nombre.' + (puedeProyectar ? ' Clic en una barra abre su ejecución.' : '')" :config="graficaAvance">
                <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo agrupar el avance">
                    <button v-for="(nombre, clave) in { sectores: 'Por sector', dependencias: 'Por dependencia' }" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                        :class="{ 'opciones-tarjeta__opcion--activa': strAvance == clave }" :aria-checked="strAvance == clave" @click="strAvance = clave"><strong>{{ nombre }}</strong></button>
                </div>
            </ficha-grafica>
            <ficha-grafica :ancha="!objHistorico" titulo="Proyectos: tamaño y avance" ayuda="A la derecha, los de más presupuesto; abajo, los que menos han obligado. Pase el cursor para ver cuál es." :config="graficaProyectos"></ficha-grafica>
            <ficha-grafica v-if="objHistorico" titulo="Compromisos por tipo de gasto" :ayuda="'En los mismos días de cada año, hasta el ' + objHistorico.corte + '.'" :config="graficaTipos"></ficha-grafica>
            <ficha-tabla titulo="Saldo de los rubros" ayuda="Lo que queda del presupuesto definitivo después de las disponibilidades. Sobregirado es el que tiene más disponibilidades que presupuesto." buscar="Rubro, BPIN, nombre, dependencia o fuente" :columnas="columnas.rubros" :filas="filasRubros" vacio="Ningún rubro está en este caso.">
                <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Qué rubros listar">
                    <button v-for="grupo in gruposRubros" :key="grupo.clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                        :class="{ 'opciones-tarjeta__opcion--activa': strRubros == grupo.clave }" :aria-checked="strRubros == grupo.clave" @click="strRubros = grupo.clave"><strong>{{ grupo.nombre }} ({{ grupo.filas.length }})</strong></button>
                </div>
            </ficha-tabla>
            <ficha-tabla titulo="Funcionamiento y deuda por concepto" ayuda="La inversión no está aquí: su detalle es el de los proyectos." buscar="Cuenta o concepto" :columnas="columnas.gastos" :filas="objDatos.tablas.gastos"></ficha-tabla>
            <ficha-tabla titulo="Ejecución por vigencia del gasto" ayuda="Separa lo del año de las reservas y las vigencias futuras." :columnas="columnas.vigencias" :filas="objDatos.tablas.vigencias"></ficha-tabla>
            <p v-if="puedeProyectar" class="nota-ayuda ejecucion-dependencia__ancha">La proyección a diciembre está en la ejecución de gastos por dependencia.
                <button type="button" class="btn btn-secondary btn-sm" @click="abrir('gastos')">Abrir la ejecución</button></p>
        </div>

        <div v-else-if="strPestana == 'equilibrio'" class="ejecucion-dependencia__graficas">
            <ficha-grafica ancha titulo="Recaudado, comprometido y pagado por fuente" :ayuda="'Primero, las fuentes con más compromisos sin recaudo que los respalde. ' + notaFuentes" :config="graficaEquilibrio"></ficha-grafica>
            <ficha-grafica ancha titulo="Del presupuesto inicial al definitivo" ayuda="Cuánto cambió el presupuesto en el periodo. Los traslados mueven plata entre rubros de gastos: lo que entra a unos (crédito) sale de otros (contracrédito) y el total no cambia. Ingresos y gastos deben terminar iguales." :config="graficaModificaciones"></ficha-grafica>
            <ficha-tabla titulo="Cómo cerraría cada fuente" ayuda="Si el año terminara en la fecha final: lo que queda del recaudo después de pagar, y si alcanza para las cuentas por pagar y las reservas. No es el saldo en bancos." buscar="Código o nombre de la fuente" :columnas="columnas.cierre" :filas="objDatos.tablas.cierre"></ficha-tabla>
        </div>

        <div v-else class="ejecucion-dependencia__graficas">
            <ficha-grafica titulo="Compromisos sin obligar" ayuda="Por los días que lleva el RP a la fecha final. Clic en una barra lista sus RP." :config="graficaRps"></ficha-grafica>
            <ficha-grafica titulo="Disponibilidades sin comprometer" ayuda="Por los días que lleva el CDP a la fecha final. Clic en una barra lista sus CDP." :config="graficaCdps"></ficha-grafica>
            <ficha-grafica ancha titulo="Terceros con más saldo por obligar" ayuda="El porcentaje es de todo lo que falta por obligar. Clic en una barra lista sus RP." :config="graficaTerceros"></ficha-grafica>
            <figure class="ejecucion-dependencia__ancha">
                <figcaption>
                    <span>{{ objDetalle.tipo == 'rps' ? 'Compromisos sin obligar' : 'Disponibilidades sin comprometer' }}: {{ documentos.length }} por {{ pesos(saldoDocumentos) }}</span>
                    <button v-if="filtroDetalle" type="button" class="btn btn-secondary btn-sm" @click="detallar(objDetalle.tipo, {})">Quitar "{{ filtroDetalle }}"</button>
                    <button v-if="arrReportes.includes(objDetalle.tipo.slice(0, -1))" type="button" class="btn btn-secondary btn-sm" @click="abrir(objDetalle.tipo.slice(0, -1), objDetalle.tipo == 'rps' ? { filtro_saldo: '1' } : {})">Abrir reporte</button>
                </figcaption>
                <div v-if="!documentos.length" class="panel-formulario__vacio"><strong>Sin saldos</strong><span>No hay documentos con saldo.</span></div>
                <div v-else class="tablero-ppto__tabla">
                    <table class="table fw-normal">
                        <thead>
                            <tr>
                                <th>{{ objDetalle.tipo == 'rps' ? 'RP' : 'CDP' }}</th>
                                <th>Fecha</th>
                                <th class="text-right">Días</th>
                                <th>{{ objDetalle.tipo == 'rps' ? 'Tercero' : 'Solicitante' }}</th>
                                <th>Objeto</th>
                                <th class="text-right">Valor</th>
                                <th class="text-right">{{ objDetalle.tipo == 'rps' ? 'Obligado' : 'Comprometido' }}</th>
                                <th class="text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="documento in documentos" :key="documento.entidad + '|' + documento.vigencia + '|' + documento.numero">
                                <td class="text-nowrap"><a v-if="!documento.entidad" :href="enlaceDocumento(documento)" target="_blank">{{ documento.numero }}</a><span v-else>{{ documento.numero }} <span class="celda-secundaria">{{ documento.entidad }}</span></span></td>
                                <td class="text-nowrap">{{ documento.fecha }}</td>
                                <td class="text-right">{{ documento.dias }}</td>
                                <td>{{ documento.tercero }}</td>
                                <td class="tablero-ppto__objeto" :title="documento.objeto">{{ documento.objeto }}</td>
                                <td class="text-right text-nowrap">{{ pesos(documento.valor) }}</td>
                                <td class="text-right text-nowrap">{{ pesos(documento.ejecutado) }}</td>
                                <td class="text-right text-nowrap"><strong>{{ pesos(documento.saldo) }}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </figure>
            <ficha-tabla titulo="Cuentas por pagar" :ayuda="'Los RP con algo obligado que no se ha pagado, primero los más viejos. En la ejecución de gastos, lo obligado sin pagar suma ' + pesos(objDatos.gastos.cuentas_por_pagar) + ': si aquí suma más, hay egresos que no quedaron unidos a su RP.'" buscar="RP, obligación, tercero u objeto" :columnas="columnas.por_pagar" :filas="objDatos.tablas.por_pagar" vacio="Todo lo obligado está pagado."></ficha-tabla>
            <ficha-tabla titulo="Compromisos por tercero" ayuda="Todo lo comprometido con cada uno en el rango, tenga saldo o no." buscar="Documento o nombre" :columnas="columnas.terceros" :filas="objDatos.tablas.terceros"></ficha-tabla>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
