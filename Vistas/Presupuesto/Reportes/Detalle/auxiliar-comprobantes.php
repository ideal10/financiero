<?php
/**
 * Presupuesto > Reportes > Auxiliar por comprobante: se abre con doble clic
 * en una celda de la ejecución de gastos o de inversión. El rubro y los
 * clasificadores vienen de la URL; se pueden cambiar el tipo de comprobante,
 * las fechas y el detalle por cuenta. Estilos: "Pantallas en paneles" y
 * "Auxiliar por comprobante" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Detalle/auxiliar_comprobantes.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los comprobantes que suman en una celda de la ejecución de gastos o de inversión: cada documento con su valor,
        sus reversiones en "Reversado" y la cadena de documentos a la que pertenece. El neto es el valor de la celda.
        Clic en un número abre el documento en otra pestaña.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
            <span class="panel-formulario__etiqueta">{{ strRubro }}</span>
        </header>
        <div class="panel-formulario__rejilla auxiliar-comprobantes__filtros">
            <div class="form-control auxiliar-comprobantes__tipo">
                <span class="form-label">Comprobante</span>
                <div class="segmentado" role="radiogroup" aria-label="Tipo de comprobante">
                    <button v-for="(nombre, codigo) in tipos" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.tipo_comprobante == codigo"
                        :class="{ 'segmentado--activo': objFiltros.tipo_comprobante == codigo }" @click="elegirTipo(codigo)">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="comprobantes-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="comprobantes-fecha-inicial" type="date" v-model="objFiltros.fechaIni">
                <span v-if="objErrores.fechaIni" class="text-danger celda-secundaria">{{ objErrores.fechaIni[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="comprobantes-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="comprobantes-fecha-final" type="date" v-model="objFiltros.fechaFin">
                <span v-if="objErrores.fechaFin" class="text-danger celda-secundaria">{{ objErrores.fechaFin[0] }}</span>
            </div>
            <div class="form-control">
                <span class="form-label">Detalle</span>
                <label class="auxiliar-comprobantes__casilla">
                    <span class="form-switch"><input type="checkbox" v-model="blnPorCuenta" @change="generar()"><span></span></span>
                    Una fila por cuenta
                </label>
            </div>
        </div>
        <p class="auxiliar-comprobantes__clasificadores">{{ strClasificadores }}</p>
        <div class="d-flex justify-end gap-2">
            <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }} · {{ arrComprobantes.length }} filas</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div v-for="total in arrResumen" :key="total.etiqueta" class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': total.valor < 0 }">
                <span>{{ total.etiqueta }}</span>
                <strong>${{ formato(total.valor) }}</strong>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>{{ strTitulo }}</h2>
        </header>
        <div class="captura-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="comprobantes-buscar">Buscar</label>
                <input id="comprobantes-buscar" type="search" v-model="strBuscar" placeholder="Número, objeto, cuenta, CPC o documento de la cadena">
            </div>
        </div>
        <div class="ejecucion-gastos__contenedor">
            <table class="table fw-normal ejecucion-gastos__tabla auxiliar-comprobantes__tabla">
                <thead>
                    <tr>
                        <th class="text-center">Número</th>
                        <th class="text-center">Fecha</th>
                        <th>Objeto</th>
                        <th class="text-center">Mov.</th>
                        <th>Cuenta CCPET</th>
                        <th>CPC</th>
                        <th class="text-right">Valor</th>
                        <th class="text-right">Reversado</th>
                        <th class="text-center">CDP</th>
                        <th class="text-center">RP</th>
                        <th class="text-center">CxP</th>
                        <th class="text-center">Egreso</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice" :class="{ 'auxiliar-comprobantes__reversion': fila.valor_reversado != 0 }">
                        <td class="text-center text-nowrap">
                            <a href="#" @click.prevent="abrirNumero(fila)">{{ fila.numero }}</a>
                            <span v-if="fila.clase == 'nomina'" class="celda-secundaria">Nómina</span>
                        </td>
                        <td class="text-center text-nowrap">{{ fila.fecha }}</td>
                        <td class="auxiliar-comprobantes__texto">{{ fila.objeto }}</td>
                        <td class="text-center">{{ fila.tipo_movimiento }}</td>
                        <td class="auxiliar-comprobantes__texto">{{ fila.cuenta }}</td>
                        <td class="auxiliar-comprobantes__texto">{{ fila.cpc }}</td>
                        <td class="text-right text-nowrap">${{ formato(fila.valor) }}</td>
                        <td class="text-right text-nowrap">${{ formato(fila.valor_reversado) }}</td>
                        <td class="text-center"><enlaces :numeros="fila.cdps" @abrir="(n) => abrir('cdp', n, fila.vigencia)"></enlaces></td>
                        <td class="text-center"><enlaces :numeros="fila.rps" @abrir="(n) => abrir('rp', n, fila.vigencia)"></enlaces></td>
                        <td class="text-center">
                            <enlaces v-if="fila.obligaciones.length" :numeros="fila.obligaciones" @abrir="(n) => abrir('orden', n)"></enlaces>
                            <enlaces v-else :numeros="fila.nominas" @abrir="(n) => abrir('nomina', n)"></enlaces>
                        </td>
                        <td class="text-center">
                            <enlaces v-if="fila.egresos.length" :numeros="fila.egresos" @abrir="(n) => abrir('egreso', n)"></enlaces>
                            <enlaces v-else :numeros="fila.egresos_nomina" @abrir="(n) => abrir('egreso_nomina', n)"></enlaces>
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="arrComprobantes.length">
                    <tr class="auxiliar-presupuestal__total">
                        <td colspan="6">Total</td>
                        <td class="text-right text-nowrap">${{ formato(totalVisible('valor')) }}</td>
                        <td class="text-right text-nowrap">${{ formato(totalVisible('valor_reversado')) }}</td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>{{ arrComprobantes.length ? 'Ninguna fila coincide' : 'No hay comprobantes' }}</strong>
                <span>{{ arrComprobantes.length ? 'Cambie la búsqueda.' : 'Cambie el tipo de comprobante o las fechas.' }}</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
