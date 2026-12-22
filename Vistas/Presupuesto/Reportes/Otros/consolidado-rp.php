<?php
/**
 * Presupuesto > Reportes > Reporte de compromisos: los RP de un rango por
 * rubro, con lo obligado, lo pagado y los saldos, y las gráficas de lo expedido
 * por mes. Estilos: "Pantallas en paneles", "Ejecución presupuestal de gastos
 * - General", "Ejecución de gastos por dependencia" (las gráficas) y
 * "Reportes de compromisos y de disponibilidades" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Otros/consolidado_rp.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los registros presupuestales expedidos entre las dos fechas, uno por rubro. El compromiso ya descuenta las reversiones;
        las reversiones, obligaciones y pagos cuentan si su fecha está en el mismo rango. Clic en el RP o en el CDP abre el documento en otra pestaña.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <div class="form-control">
                <label class="form-label" for="compromisos-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="compromisos-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="compromisos-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="compromisos-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Dependencia</span>
                <selector-multiple v-model="objFiltros.dependencia" :opciones="arrDependencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Vigencia del gasto</span>
                <selector-multiple v-model="objFiltros.vigencia" :opciones="arrVigencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <label class="form-label" for="compromisos-tipo">Tipo de gasto</label>
                <select id="compromisos-tipo" v-model="objFiltros.tipo">
                    <option value="">Todos</option>
                    <option v-for="opcion in arrTipos" :key="opcion.codigo" :value="opcion.codigo">{{ opcion.codigo }} - {{ opcion.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="compromisos-saldo">Saldo del compromiso</label>
                <select id="compromisos-saldo" v-model="objFiltros.filtro_saldo">
                    <option value="">Todo</option>
                    <option value="1">Con saldo</option>
                    <option value="2">Sin saldo</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="compromisos-pagar">Por pagar</label>
                <select id="compromisos-pagar" v-model="objFiltros.filtro_pagar">
                    <option value="">Todo</option>
                    <option value="1">Con saldo</option>
                    <option value="2">Sin saldo</option>
                </select>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
    </section>

    <section v-if="objGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }} · {{ arrFilas.length }} filas</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div v-for="columna in columnas" :key="columna.campo" class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': objTotales[columna.campo] < 0 }">
                <span>{{ columna.nombre }}</span>
                <strong>${{ formato(objTotales[columna.campo]) }}</strong>
            </div>
        </div>
        <details v-if="arrPagosSinRp.length" class="nota-ayuda nota-ayuda--alerta">
            <summary>{{ strNotaSinRp }}</summary>
            <div class="ejecucion-gastos__contenedor">
                <table class="table fw-normal ejecucion-gastos__tabla">
                    <thead>
                        <tr>
                            <th>Egreso</th>
                            <th>Concepto</th>
                            <th class="text-center">Fecha</th>
                            <th>Motivo</th>
                            <th class="text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="pago in arrPagosSinRp" :key="pago.nomina + pago.egreso">
                            <td class="text-nowrap"><a :href="enlaceEgreso(pago)" target="_blank" rel="noopener">{{ pago.nomina ? 'Nómina ' : '' }}{{ pago.egreso }}</a></td>
                            <td>{{ pago.concepto }}</td>
                            <td class="text-center text-nowrap">{{ pago.fecha }}</td>
                            <td>{{ pago.motivo }}</td>
                            <td class="text-right text-nowrap">${{ formato(pago.valor) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Compromisos</h2>
        </header>
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver el reporte">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>
        <div v-if="strPestana == 'graficas' && objGenerado">
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra">
                    <span>RP expedidos</span>
                    <strong>{{ expedido.cantidad }}</strong>
                </div>
                <div class="resumen-modificacion__cifra">
                    <span>Valor expedido, sin descontar reversiones</span>
                    <strong>${{ formato(expedido.valor) }}</strong>
                </div>
            </div>
            <div class="ejecucion-dependencia__graficas consolidado-rp__graficas">
                <figure><figcaption>RP expedidos por mes</figcaption><grafica :config="graficas.cantidad"></grafica></figure>
                <figure><figcaption>Valor expedido por mes</figcaption><grafica :config="graficas.valor"></grafica></figure>
            </div>
        </div>
        <div v-if="strPestana == 'tabla' && arrFilas.length" class="captura-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="compromisos-buscar">Buscar</label>
                <input id="compromisos-buscar" type="search" v-model="strBuscar" placeholder="RP, CDP, rubro, tercero, objeto o contrato">
            </div>
        </div>
        <div v-if="strPestana == 'tabla' || !objGenerado" class="ejecucion-gastos__contenedor">
            <table v-if="filasVisibles.length" class="table fw-normal ejecucion-gastos__tabla">
                <thead>
                    <tr>
                        <th class="text-center">RP</th>
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th class="text-center">Fecha</th>
                        <th class="text-center">CDP</th>
                        <th>Documento</th>
                        <th>Nombre</th>
                        <th>Objeto</th>
                        <th class="text-center">Contrato</th>
                        <th v-for="columna in columnas" :key="columna.campo" class="text-right">{{ columna.nombre }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice">
                        <td class="text-center"><a :href="enlace('registro-presupuestal', fila.rp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.rp }}</a></td>
                        <td>{{ fila.rubro }}</td>
                        <td class="consolidado-rp__texto">{{ fila.descripcion }}</td>
                        <td class="text-center text-nowrap">{{ fila.fecha }}</td>
                        <td class="text-center"><a :href="enlace('cdp', fila.cdp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.cdp }}</a></td>
                        <td class="text-nowrap">{{ fila.documento }}</td>
                        <td>{{ fila.tercero }}</td>
                        <td class="consolidado-rp__texto">{{ fila.objeto }}</td>
                        <td class="text-center">{{ fila.contrato }}</td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap" :class="{ 'consolidado-rp__negativo': fila[columna.campo] < 0 }">${{ formato(fila[columna.campo]) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="9">Total</th>
                        <th v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">${{ formato(totalVisible(columna.campo)) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-else-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else class="panel-formulario__vacio">
                <strong>{{ !objGenerado ? 'Aún no hay datos' : arrFilas.length ? 'Ninguna fila coincide' : 'No hay compromisos' }}</strong>
                <span>{{ !objGenerado ? 'Elija los filtros y pulse Generar.' : arrFilas.length ? 'Cambie la búsqueda.' : 'Cambie las fechas o los filtros.' }}</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
