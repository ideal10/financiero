<?php
/**
 * Presupuesto > Reportes > Saldos de registros presupuestales: lo que vale
 * cada RP, lo obligado y lo que falta por ejecutar, por rubro o acumulado.
 * La tabla es el último bloque para que se desplace ella y no la página; datos
 * y métodos: assets/js/Presupuesto/Reportes/Otros/saldos_rp.js.
 */
$fecha = static fn (string $clave): string => htmlspecialchars((string) $data[$clave], ENT_QUOTES, 'UTF-8');
headerAdmin($data);
?>
<p class="nota-ayuda">
    El saldo de cada registro presupuestal a hoy: su valor, sin lo reversado, menos lo obligado. Las fechas son las de expedición del RP.
    Busque por el número del contrato, por las dos fechas o por ambos; con solo el contrato busca en todos los años.
</p>
<div v-show="!isFiltrosOcultos">
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="saldos-rp-contrato">Número de contrato</label>
            <input id="saldos-rp-contrato" type="search" v-model="objFiltros.contrato" placeholder="Todo o parte del número" @keyup.enter="generar()">
            <span v-if="objErrores.contrato" class="text-danger celda-secundaria">{{ objErrores.contrato[0] }}</span>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="saldos-rp-fecha-inicial">Fecha inicial</label>
            <input id="saldos-rp-fecha-inicial" type="date" data-inicial="<?= $fecha('fecha_inicial') ?>" v-model="objFiltros.fecha_inicial">
            <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="saldos-rp-fecha-final">Fecha final</label>
            <input id="saldos-rp-fecha-final" type="date" data-inicial="<?= $fecha('fecha_final') ?>" v-model="objFiltros.fecha_final">
            <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
        </div>
        <div class="form-control campo-lg">
            <span class="form-label">Ver</span>
            <div class="segmentado" role="group" aria-label="Cómo ver los saldos">
                <button type="button" :class="{ 'segmentado--activo': objFiltros.acumulado == '0' }" :aria-pressed="String(objFiltros.acumulado == '0')" @click="elegir('acumulado', '0')">Por rubro</button>
                <button type="button" :class="{ 'segmentado--activo': objFiltros.acumulado == '1' }" :aria-pressed="String(objFiltros.acumulado == '1')" @click="elegir('acumulado', '1')">Acumulado por RP</button>
            </div>
        </div>
        <div class="form-control campo-lg">
            <span class="form-label">Saldo por ejecutar</span>
            <div class="segmentado" role="group" aria-label="Qué saldos mostrar">
                <button type="button" :class="{ 'segmentado--activo': objFiltros.con_saldo == '0' }" :aria-pressed="String(objFiltros.con_saldo == '0')" @click="elegir('con_saldo', '0')">Todos</button>
                <button type="button" :class="{ 'segmentado--activo': objFiltros.con_saldo == '1' }" :aria-pressed="String(objFiltros.con_saldo == '1')" @click="elegir('con_saldo', '1')">Solo con saldo</button>
            </div>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="saldos-rp-buscar">Buscar en el resultado</label>
            <input id="saldos-rp-buscar" type="search" v-model="strBuscar" :disabled="!arrFilas.length" placeholder="RP, CDP, contrato, tercero, concepto o rubro">
        </div>
    </div>
</div>
<div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
    <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<h2 class="titulos m-0">Saldos<span v-if="objGenerado">: {{ intCantidad }} RP · {{ strDescripcion }}</span></h2>
<div class="table-responsive overflow-auto">
    <table class="table fw-normal">
        <thead>
            <tr>
                <th class="text-center">Contrato</th>
                <th class="text-center">RP</th>
                <th class="text-center">Vigencia</th>
                <th class="text-center">CDP</th>
                <th>Concepto</th>
                <th class="text-center">Fecha RP</th>
                <th>Tercero</th>
                <template v-if="!blnAcumulado">
                    <th>Rubro</th>
                    <th>Cuenta CCPET</th>
                    <th>Fuente</th>
                    <th class="text-center">CPC</th>
                    <th class="text-center">Medio de pago</th>
                    <th class="text-center">Vigencia del gasto</th>
                    <th>BPIN</th>
                    <th>Programático</th>
                    <th class="text-center">Sección</th>
                </template>
                <th class="text-right">Valor RP</th>
                <th class="text-right">Obligado</th>
                <th class="text-right">Saldo por ejecutar</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="!filasVisibles.length">
                <td :colspan="blnAcumulado ? 10 : 19" class="text-center">{{ strVacio }}</td>
            </tr>
            <tr v-for="(fila, indice) in filasVisibles" :key="indice">
                <td class="text-center">{{ fila.contrato }}</td>
                <td class="text-center"><a :href="enlace('registro-presupuestal', fila.rp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.rp }}</a></td>
                <td class="text-center">{{ fila.vigencia }}</td>
                <td class="text-center"><a :href="enlace('cdp', fila.cdp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.cdp }}</a></td>
                <td class="consolidado-rp__texto">{{ fila.concepto }}</td>
                <td class="text-center text-nowrap">{{ fila.fecha }}</td>
                <td>{{ fila.tercero }}<div class="celda-secundaria">{{ fila.documento }}</div></td>
                <template v-if="!blnAcumulado">
                    <td>{{ fila.rubro }}</td>
                    <td>{{ fila.cuenta }}<div class="celda-secundaria">{{ fila.nombreCuenta }}</div></td>
                    <td>{{ fila.fuente }}<div class="celda-secundaria">{{ fila.nombreFuente }}</div></td>
                    <td class="text-center">{{ fila.cpc }}</td>
                    <td class="text-center">{{ fila.medioPago }}</td>
                    <td class="text-center">{{ fila.vigenciaGasto }}</td>
                    <td>{{ fila.bpin }}</td>
                    <td>{{ fila.programatico }}</td>
                    <td class="text-center">{{ fila.seccion }}</td>
                </template>
                <td class="text-right text-nowrap">${{ formato(fila.valor) }}</td>
                <td class="text-right text-nowrap">${{ formato(fila.obligado) }}</td>
                <td class="text-right text-nowrap" :class="{ 'consolidado-rp__negativo': fila.saldo < 0 }">${{ formato(fila.saldo) }}</td>
            </tr>
        </tbody>
        <tfoot v-if="filasVisibles.length" class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td :colspan="blnAcumulado ? 7 : 16" class="text-right">Total</td>
                <td class="text-right text-nowrap">${{ formato(totalVisible('valor')) }}</td>
                <td class="text-right text-nowrap">${{ formato(totalVisible('obligado')) }}</td>
                <td class="text-right text-nowrap">${{ formato(totalVisible('saldo')) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
