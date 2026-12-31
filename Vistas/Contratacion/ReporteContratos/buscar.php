<?php
/**
 * Contratación > Reportes > Reporte Contratos: los contratos con
 * sus adiciones, su ejecución y sus alertas; lo contratado con cada tercero y
 * las gráficas. Estilos: "Pantallas en paneles", los de las ejecuciones y
 * "Reporte de contratos" de css/style.css; datos y métodos:
 * assets/js/Contratacion/ReporteContratos/reporte_contratos.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los contratos registrados entre las dos fechas, cada uno con sus adiciones. Lo ejecutado, el estado y las alertas son los de la fecha final.
        Clic en una fila muestra sus registros, sus RP y sus pagos.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros reporte-contratos__filtros">
            <div class="form-control">
                <label class="form-label" for="contratos-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="contratos-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="contratos-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="contratos-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control reporte-contratos__doble">
                <label class="form-label" for="contratos-texto">Buscar</label>
                <input id="contratos-texto" type="search" v-model="objFiltros.texto" placeholder="Número, contratista, objeto, SECOP, CDP 45 o RP 45" @keyup.enter="generar()">
            </div>
            <div class="form-control">
                <span class="form-label">Mostrar</span>
                <div class="segmentado" role="radiogroup" aria-label="Contratos o actos administrativos">
                    <button v-for="(nombre, clave) in objClases" :key="clave" type="button" role="radio" :aria-checked="objFiltros.clase == clave"
                        :class="{ 'segmentado--activo': objFiltros.clase == clave }" @click="objFiltros.clase = clave">{{ nombre }}</button>
                </div>
            </div>
            <div v-for="lista in listas" :key="lista.clave" class="form-control">
                <span class="form-label">{{ lista.nombre }}</span>
                <selector-multiple v-model="objFiltros[lista.clave]" :opciones="objListas[lista.clave] || []" :vacio="lista.vacio"></selector-multiple>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-white" :disabled="blnCargando" @click="limpiar()">Limpiar filtros</button>
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
    </section>

    <section v-if="objGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }}</span>
        </header>
        <div class="resumen-modificacion reporte-contratos__resumen">
            <div class="resumen-modificacion__cifra">
                <span>Contratado</span>
                <strong>${{ formato(objTotales.total) }}</strong>
                <small>{{ arrContratos.length }} contratos · adiciones ${{ formato(objTotales.adiciones) }}</small>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Comprometido</span>
                <strong>${{ formato(objTotales.compromiso) }}</strong>
                <small>{{ parte(objTotales.compromiso, objTotales.total) }} de lo contratado</small>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Ejecutado</span>
                <strong>${{ formato(objTotales.obligacion) }}</strong>
                <small>{{ parte(objTotales.obligacion, objTotales.compromiso) }} de lo comprometido</small>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Por ejecutar</span>
                <strong>${{ formato(objTotales.saldo) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Pagado</span>
                <strong>${{ formato(objTotales.pago) }}</strong>
                <small>Por pagar ${{ formato(objTotales.por_pagar) }}</small>
            </div>
        </div>
        <div v-if="arrContratos.length" class="reporte-contratos__conteos">
            <div>
                <span class="form-label">Estado</span>
                <button v-for="(cantidad, nombre) in objConteos.estados" :key="nombre" type="button" class="reporte-contratos__conteo" :class="{ 'reporte-contratos__conteo--activo': strEstado == nombre }"
                    :aria-pressed="strEstado == nombre" @click="alternar('strEstado', nombre)">{{ nombre }} <strong>{{ cantidad }}</strong></button>
            </div>
            <div v-if="objConteos.alertas.length">
                <span class="form-label">Para revisar</span>
                <button v-for="alerta in objConteos.alertas" :key="alerta.nombre" type="button" class="reporte-contratos__conteo reporte-contratos__conteo--alerta" :class="{ 'reporte-contratos__conteo--activo': strAlerta == alerta.nombre }"
                    :aria-pressed="strAlerta == alerta.nombre" :title="alerta.explicacion" @click="alternar('strAlerta', alerta.nombre)">{{ alerta.nombre }} <strong>{{ alerta.cantidad }}</strong></button>
            </div>
            <p v-if="alertaElegida" class="nota-ayuda nota-ayuda--alerta">{{ alertaElegida.nombre }}: {{ alertaElegida.explicacion }}</p>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Contratos</h2>
            <span v-if="objGenerado && strPestana == 'contratos'" class="panel-formulario__etiqueta">{{ contratosVisibles.length }} de {{ arrContratos.length }}</span>
        </header>
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver el reporte">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>

        <div v-if="!arrContratos.length" class="panel-formulario__vacio">
            <strong>{{ blnCargando ? 'Cargando…' : objGenerado ? 'No hay contratos' : 'Aún no hay datos' }}</strong>
            <span v-if="!blnCargando">{{ objGenerado ? 'Cambie las fechas o los filtros.' : 'Elija los filtros y pulse Generar.' }}</span>
        </div>

        <div v-else-if="strPestana == 'contratos'" class="ejecucion-gastos__contenedor">
            <table v-if="contratosVisibles.length" class="table fw-normal ejecucion-gastos__tabla reporte-contratos__tabla">
                <thead>
                    <tr>
                        <th>Contrato</th>
                        <th>Contratista</th>
                        <th>Objeto</th>
                        <th>Plazo</th>
                        <th>Estado</th>
                        <th v-for="(nombre, campo) in objCifras" :key="campo" class="text-right">{{ nombre }}</th>
                    </tr>
                </thead>
                <tbody v-for="contrato in contratosVisibles" :key="contrato.id">
                    <tr class="reporte-contratos__fila" @click="abrir(contrato)">
                        <td>
                            <button type="button" class="reporte-contratos__abrir" :aria-expanded="intAbierto == contrato.id" @click.stop="abrir(contrato)">
                                <span aria-hidden="true">{{ intAbierto == contrato.id ? '−' : '+' }}</span> {{ contrato.numero }}
                            </button>
                            <span class="celda-secundaria">{{ contrato.tipo }}</span>
                        </td>
                        <td>{{ contrato.contratista || 'No está en terceros' }}<span class="celda-secundaria">{{ contrato.documento }}</span></td>
                        <td class="reporte-contratos__objeto">
                            <span class="reporte-contratos__recorte" :title="contrato.objeto">{{ contrato.objeto }}</span>
                            <span v-for="alerta in contrato.alertas" :key="alerta" class="reporte-contratos__alerta">{{ alerta }}</span>
                        </td>
                        <td class="text-nowrap">{{ contrato.inicio || '—' }}<br>{{ contrato.terminacion || '—' }}<span class="celda-secundaria">{{ contrato.plazo }}{{ contrato.terminacion != contrato.terminacion_inicial ? ' y prórroga' : '' }}</span></td>
                        <td class="reporte-contratos__estado">
                            <strong>{{ contrato.estado }}</strong>
                            <span class="celda-secundaria">Ejecutado {{ porciento(contrato.ejecutado) }}</span>
                            <span class="celda-secundaria">Plazo {{ porciento(contrato.plazo_corrido) }}</span>
                        </td>
                        <td v-for="(nombre, campo) in objCifras" :key="campo" class="text-right text-nowrap" :class="{ 'consolidado-rp__negativo': contrato[campo] < 0 }">{{ formato(contrato[campo]) }}</td>
                    </tr>
                    <tr v-if="intAbierto == contrato.id" class="reporte-contratos__detalle">
                        <td :colspan="5 + Object.keys(objCifras).length">
                            <div class="reporte-contratos__panel">
                                <p>{{ contrato.objeto }}</p>
                                <dl>
                                    <div><dt>Modalidad</dt><dd>{{ contrato.modalidad || 'Sin modalidad' }}</dd></div>
                                    <div><dt>Supervisor</dt><dd>{{ contrato.nombre_supervisor || contrato.supervisor || 'Sin supervisor' }}</dd></div>
                                    <div><dt>Código SECOP</dt><dd>{{ contrato.secop || 'Sin código' }}</dd></div>
                                </dl>
                                <h3>Registros</h3>
                                <table class="table fw-normal">
                                    <thead><tr><th>Registro</th><th>Clase</th><th>Número</th><th>CDP</th><th>Fecha</th><th>Inicio</th><th>Terminación</th><th>Plazo</th><th class="text-right">Valor</th></tr></thead>
                                    <tbody>
                                        <tr v-for="registro in contrato.registros" :key="registro.id">
                                            <td><a :href="enlace('presupuesto/procesos/registro-contrato/editar', registro.id)" target="_blank" rel="noopener">{{ registro.codigo }}</a></td>
                                            <td>{{ registro.clase }}</td>
                                            <td>{{ registro.contrato || '—' }}</td>
                                            <td><a :href="enlace('presupuesto/procesos/cdp/ver', registro.cdp, registro.vigencia)" target="_blank" rel="noopener">{{ registro.cdp }}</a></td>
                                            <td>{{ registro.fecha }}</td>
                                            <td>{{ registro.inicio }}</td>
                                            <td>{{ registro.terminacion }}</td>
                                            <td>{{ registro.plazo }}</td>
                                            <td class="text-right">{{ formato(registro.valor) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <h3>Registros presupuestales</h3>
                                <p v-if="!contrato.rps.length" class="celda-secundaria">No tiene RP vigentes en la fecha final.</p>
                                <table v-else class="table fw-normal">
                                    <thead><tr><th>RP</th><th>CDP</th><th>Fecha</th><th>Tercero</th><th class="text-right">Comprometido</th><th class="text-right">Ejecutado</th><th class="text-right">Pagado</th></tr></thead>
                                    <tbody>
                                        <tr v-for="rp in contrato.rps" :key="rp.vigencia + '-' + rp.numero">
                                            <td><a :href="enlace('presupuesto/procesos/registro-presupuestal/ver', rp.numero, rp.vigencia)" target="_blank" rel="noopener">{{ rp.numero }}</a></td>
                                            <td>{{ rp.cdp }}</td>
                                            <td>{{ rp.fecha }}</td>
                                            <td>{{ rp.documento }}</td>
                                            <td class="text-right">{{ formato(rp.compromiso) }}</td>
                                            <td class="text-right">{{ formato(rp.obligacion) }}</td>
                                            <td class="text-right">{{ formato(rp.pago) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <h3>Órdenes de pago y egresos</h3>
                                <p v-if="!arrMovimientos" class="celda-secundaria">Cargando…</p>
                                <p v-else-if="!arrMovimientos.length" class="celda-secundaria">No tiene órdenes de pago ni egresos hasta la fecha final.</p>
                                <table v-else class="table fw-normal">
                                    <thead><tr><th>Documento</th><th>Número</th><th>Orden</th><th>RP</th><th>Fecha</th><th>Concepto</th><th class="text-right">Valor</th></tr></thead>
                                    <tbody>
                                        <tr v-for="movimiento in arrMovimientos" :key="movimiento.clase + movimiento.numero">
                                            <td>{{ movimiento.clase }}</td>
                                            <td><a :href="enlace(movimiento.clase == 'Egreso' ? 'tesoreria/pagos/egresos/ver' : 'tesoreria/pagos/obligaciones/ver', movimiento.numero)" target="_blank" rel="noopener">{{ movimiento.numero }}</a></td>
                                            <td>{{ movimiento.orden }}</td>
                                            <td>{{ movimiento.rp }}</td>
                                            <td>{{ movimiento.fecha }}</td>
                                            <td>{{ movimiento.concepto }}</td>
                                            <td class="text-right">{{ formato(movimiento.valor) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5">Total</th>
                        <th v-for="(nombre, campo) in objCifras" :key="campo" class="text-right text-nowrap">{{ formato(totalVisible(campo)) }}</th>
                    </tr>
                </tfoot>
            </table>
            <div v-else class="panel-formulario__vacio">
                <strong>Ningún contrato coincide</strong>
                <span>Quite el estado o la alerta que eligió en el resumen.</span>
            </div>
        </div>

        <div v-else-if="strPestana == 'contratistas'" class="ejecucion-gastos__contenedor">
            <table class="table fw-normal ejecucion-gastos__tabla">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Contratista</th>
                        <th class="text-right">Contratos</th>
                        <th class="text-right">% de lo contratado</th>
                        <th v-for="(nombre, campo) in objCifras" :key="campo" class="text-right">{{ nombre }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in arrContratistas" :key="fila.documento">
                        <td>{{ fila.documento }}</td>
                        <td>{{ fila.contratista || 'No está en terceros' }}</td>
                        <td class="text-right">{{ fila.contratos }}</td>
                        <td class="text-right">{{ parte(fila.total, objTotales.total) }}</td>
                        <td v-for="(nombre, campo) in objCifras" :key="campo" class="text-right text-nowrap">{{ formato(fila[campo]) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">{{ arrContratistas.length }} contratistas</th>
                        <th class="text-right">{{ arrContratos.length }}</th>
                        <th></th>
                        <th v-for="(nombre, campo) in objCifras" :key="campo" class="text-right text-nowrap">{{ formato(objTotales[campo]) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div v-else class="ejecucion-dependencia__graficas consolidado-rp__graficas">
            <figure><figcaption>Valor por tipo de contrato</figcaption><grafica :config="graficas.tipos" :alto="graficas.tipos.alto"></grafica></figure>
            <figure><figcaption>Valor por modalidad de selección</figcaption><grafica :config="graficas.modalidades" :alto="graficas.modalidades.alto"></grafica></figure>
            <figure><figcaption>Los diez contratistas con mayor valor</figcaption><grafica :config="graficas.contratistas" :alto="graficas.contratistas.alto"></grafica></figure>
            <figure><figcaption>Contratos que inician y terminan cada mes</figcaption><grafica :config="graficas.meses" :alto="graficas.contratistas.alto"></grafica></figure>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
