<?php
/**
 * Comprobantes: las líneas y, al pie de la tabla, la fila donde se escribe una
 * nueva. En Crear siempre está; en Buscar se abre con "Agregar línea", si el
 * comprobante se puede cambiar. La incluyen comprobante-crear.php y
 * comprobante-buscar.php. Datos y métodos:
 * assets/js/Contabilidad/Procesos/comprobante.js.
 */
?>
<div class="panel-formulario__encabezado mb-1">
    <h2>Líneas <span class="panel-formulario__contador">{{ arrItems.length }}</span></h2>
    <div class="d-flex align-items-center gap-2">
        <span v-if="arrItems.length" class="badge" :class="objCuadre.clase">{{ objCuadre.texto }}</span>
        <template v-if="intPagina == 2 && isEditable">
            <button v-if="!isFilaNueva" type="button" class="btn btn-md btn-primary d-flex align-items-center" title="Abre una fila al final de la tabla para escribirla" @click="abrirNuevaLinea()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path fill="currentColor" d="M440-280h80v-160h160v-80H520v-160h-80v160H280v80h160v160Zm40 200q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q134 0 227-93t93-227q0-134-93-227t-227-93q-134 0-227 93t-93 227q0 134 93 227t227 93Zm0-320Z"/></svg>Agregar línea</button>
            <button v-else type="button" class="btn btn-md btn-white d-flex align-items-center" @click="cerrarNuevaLinea()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path fill="currentColor" d="m256-200-56-56 224-224-224-224 56-56 224 224 224-224 56 56-224 224 224 224-56 56-224-224-224 224Z"/></svg>{{ isLineaPendiente ? 'Descartar la nueva línea' : 'Cerrar' }}</button>
        </template>
    </div>
</div>
<?php /* The table is the page's last block, so the layout stretches it to the height left in the window and it scrolls inside, the titles and totals staying in view. */ ?>
<div class="table-responsive" ref="tabla">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Cuenta<span v-if="isFilaNueva" class="text-danger">*</span></th>
                <th>Tercero<span v-if="isFilaNueva" class="text-danger">*</span></th>
                <th>Centro de costo<span v-if="isFilaNueva" class="text-danger">*</span></th>
                <th>Detalle<span v-if="isFilaNueva" class="text-danger">*</span></th>
                <th style="min-width: 130px; width: 1%;">Débito</th>
                <th style="min-width: 130px; width: 1%;">Crédito</th>
                <th style="width: 1%;"></th>
            </tr>
        </thead>
        <tbody>
            <template v-if="!isEditable">
                <tr v-for="(item,index) in arrItems" :key="index">
                    <td>{{ item.cuenta }}</td>
                    <td>{{ item.tercero }}</td>
                    <td>{{ item.nombre_centro_costo }}</td>
                    <td>{{ item.detalle }}</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(item.valor_debito) }}</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(item.valor_credito) }}</td>
                    <td></td>
                </tr>
            </template>
            <tr v-else v-for="(item,index) in arrItems" :key="index" :class="{ 'linea-agregada': index === intLineaAgregada }">
                <td>
                    <div class="form-control p-0">
                        <input type="text" class="colordobleclik" title="Doble clic para cambiar la cuenta" :value="item.cuenta" @dblclick="despliegaModal('Cuentas', index)" readonly>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <input type="text" class="colordobleclik" title="Doble clic para cambiar el tercero" :value="item.tercero" @dblclick="despliegaModal('Terceros', index)" readonly>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <select v-model="item.centro_costo">
                            <option value="">Seleccione ...</option>
                            <option v-for="centro in arrCentroCostos" :key="centro.id_cc" :value="centro.id_cc">{{ centro.id_cc }} - {{ centro.nombre }}</option>
                        </select>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <input type="text" v-model="item.detalle">
                    </div>
                </td>
                <td style="min-width: 130px;">
                    <div class="form-control p-0">
                        <input type="text" class="text-right" inputmode="decimal" v-model="item.valor_debito_format" @input="formatInputNumberArray(index, 'valor_debito_format', 'valor_debito')" :readonly="item.valor_credito != 0">
                    </div>
                </td>
                <td style="min-width: 130px;">
                    <div class="form-control p-0">
                        <input type="text" class="text-right" inputmode="decimal" v-model="item.valor_credito_format" @input="formatInputNumberArray(index, 'valor_credito_format', 'valor_credito')" :readonly="item.valor_debito != 0">
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" title="Eliminar la línea" @click="eliminarItem(index)">Eliminar</button>
                </td>
            </tr>
            <tr v-if="intPagina == 2 && !arrItems.length && !isFilaNueva">
                <td colspan="7" class="text-center">{{ objCargado ? 'El comprobante no tiene líneas.' : 'Elija la categoría y el tipo para abrir un comprobante.' }}</td>
            </tr>
        </tbody>
        <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr v-if="isFilaNueva" class="linea-nueva linea-nueva--rotulo">
                <td colspan="7"><strong>+ Nueva línea</strong> · no se guarda hasta que oprima Agregar</td>
            </tr>
            <tr v-if="isFilaNueva" class="linea-nueva">
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <input type="text" id="cuenta" ref="cuenta" class="colordobleclik" aria-label="Cuenta" placeholder="Doble clic para buscar" title="Escriba el número o haga doble clic para buscar" autocomplete="off" v-model="txtNumeroCuenta" :class="{ 'border-danger': arrFaltan.includes('cuenta') }" :aria-invalid="arrFaltan.includes('cuenta')"
                            @input="txtNombreCuenta = ''; quitarFalta('cuenta')" @dblclick="despliegaModal('Cuentas')" @change="searchNombre('Cuenta', txtNumeroCuenta)">
                        <div class="celda-secundaria">{{ txtNombreCuenta || '\u00a0' }}</div>
                    </div>
                </td>
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <input type="text" id="tercero" ref="tercero" class="colordobleclik" aria-label="Tercero" placeholder="Doble clic para buscar" title="Escriba el número o haga doble clic para buscar" autocomplete="off" v-model="txtDocumentoTercero" :class="{ 'border-danger': arrFaltan.includes('tercero') }" :aria-invalid="arrFaltan.includes('tercero')"
                            @input="txtNombreTercero = ''; quitarFalta('tercero')" @dblclick="despliegaModal('Terceros')" @change="searchNombre('Tercero', txtDocumentoTercero)">
                        <div class="celda-secundaria">{{ txtNombreTercero || '\u00a0' }}</div>
                    </div>
                </td>
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <select id="centro" ref="centro" aria-label="Centro de costo" v-model="selectCentroCosto" :class="{ 'border-danger': arrFaltan.includes('centro') }" :aria-invalid="arrFaltan.includes('centro')" @change="quitarFalta('centro')">
                            <option value="">Seleccione ...</option>
                            <option v-for="item in arrCentroCostos" :key="item.id_cc" :value="item.id_cc">{{ item.id_cc }} - {{ item.nombre }}</option>
                        </select>
                    </div>
                </td>
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <input type="text" id="detalle" aria-label="Detalle" placeholder="Descripción de la línea" v-model="txtDetalle" :class="{ 'border-danger': arrFaltan.includes('detalle') }" :aria-invalid="arrFaltan.includes('detalle')" @input="quitarFalta('detalle')" @keyup.enter="agregarLinea()">
                    </div>
                </td>
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <input type="text" id="debito" class="text-right" aria-label="Débito" inputmode="decimal" placeholder="0.00" autocomplete="off" v-model="floatValorDebitoFormat" :class="{ 'border-danger': arrFaltan.includes('valor') }" :aria-invalid="arrFaltan.includes('valor')"
                            :readonly="!isValorPropuesto && floatValorCredito != 0" @focus="$event.target.select()" @input="escribirValorLinea('Debito', 'Credito')" @keyup.enter="agregarLinea()">
                    </div>
                </td>
                <td style="vertical-align: top; padding: 0.2rem;">
                    <div class="form-control p-0">
                        <input type="text" id="credito" class="text-right" aria-label="Crédito" inputmode="decimal" placeholder="0.00" autocomplete="off" v-model="floatValorCreditoFormat" :class="{ 'border-danger': arrFaltan.includes('valor') }" :aria-invalid="arrFaltan.includes('valor')"
                            :readonly="!isValorPropuesto && floatValorDebito != 0" @focus="$event.target.select()" @input="escribirValorLinea('Credito', 'Debito')" @keyup.enter="agregarLinea()">
                    </div>
                </td>
                <td class="text-center" style="vertical-align: top; padding: 0.2rem;">
                    <button type="button" class="btn btn-sm btn-primary" title="Agregar la línea (Enter)" @click="agregarLinea()">Agregar</button>
                </td>
            </tr>
            <tr class="fw-bold bg-gray">
                <td colspan="4" class="text-right" style="padding: 0.2rem;">Total:</td>
                <td class="text-right text-nowrap" style="padding: 0.2rem;">{{ $formatNumber(floatValorTotalDebito) }}</td>
                <td class="text-right text-nowrap" style="padding: 0.2rem;">{{ $formatNumber(floatValorTotalCredito) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
