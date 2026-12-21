<?php
/*
 * El formulario de la distribución CONPES que comparten Crear y Ver, con los
 * estilos de "Pantallas en paneles" de css/style.css (como Acto
 * administrativo): los datos del documento a la izquierda, la línea que se
 * agrega a la derecha y, debajo, el detalle y el comprobante. Ver pone en el
 * encabezado del primer panel sus datos propios ($encabezadoVer: número con
 * anterior y siguiente, vigencia y estado); los campos se deshabilitan con
 * soloLectura cuando el documento no se puede editar.
 */
?>
    <div class="paneles-formulario" :class="{ 'paneles-formulario--uno': soloLectura }">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Datos del documento</h2>
<?= $encabezadoVer ?? '' ?>
            </header>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label">Fecha<span v-if="!soloLectura" class="text-danger">*</span></label>
                    <input type="date" class="text-center" v-model="strFecha" :disabled="soloLectura">
                </div>
                <div class="form-control campo-doble">
                    <span class="form-label">Valor total</span>
                    <div class="valores-acto__total">
                        <span>{{ arrLineas.length }} {{ arrLineas.length == 1 ? 'ingreso' : 'ingresos' }}</span>
                        <strong>${{ $formatNumber(total) }}</strong>
                    </div>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label d-flex">Detalle<span v-if="!soloLectura" class="text-danger">*</span>
                        <span class="formulario-contador" :class="{ 'formulario-contador--excedido': strConcepto.length > largoConcepto }">{{ strConcepto.length }} / {{ largoConcepto }}</span>
                    </label>
                    <textarea class="formulario-textarea" v-model="strConcepto" rows="3" placeholder="Qué distribución CONPES se registra" :disabled="soloLectura"></textarea>
                </div>
            </div>
        </section>

        <section v-if="!soloLectura" class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Agregar ingreso</h2>
                <span class="panel-formulario__etiqueta">SGP</span>
            </header>
            <div class="panel-formulario__rejilla">
                <div class="form-control campo-ancho">
                    <span class="form-label">Tipo de movimiento<span class="text-danger">*</span></span>
                    <div class="segmentado" role="radiogroup" aria-label="Tipo de movimiento">
                        <button v-for="(nombre, codigo) in tiposMovimiento" :key="codigo" type="button" role="radio"
                            :class="{ 'segmentado--activo': objLinea.tipo == codigo }" :aria-checked="objLinea.tipo == codigo"
                            @click="objLinea.tipo = codigo">{{ nombre }}</button>
                    </div>
                </div>
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLinea.tercero }"
                    role="button" tabindex="0" @click="abrirTerceros()" @keyup.enter="abrirTerceros()">
                    <span class="selector-catalogo__etiqueta">Tercero<span class="text-danger">*</span></span>
                    <span v-if="objLinea.tercero" class="selector-catalogo__valor"><strong>{{ objLinea.tercero }}</strong>{{ objLinea.tercero_nombre }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el tercero por documento o nombre</span>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label">Ingreso<span class="text-danger">*</span></label>
                    <select v-model="objLinea.ingreso">
                        <option value="" disabled>Seleccione</option>
                        <option v-for="ingreso in arrIngresos" :key="ingreso.code" :value="ingreso.code">{{ ingreso.code }} - {{ ingreso.name }}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Centro de costo<span class="text-danger">*</span></label>
                    <select v-model="objLinea.centro_costo">
                        <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                    </select>
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label">Valor<span class="text-danger">*</span></label>
                    <span class="valores-acto__campo"><span>$</span><input type="text" v-model="objLinea.valor" inputmode="decimal" placeholder="0.00" @input="escribirValor()" @blur="formatearValor()" @focus="$event.target.select()" @keyup.enter="formatearValor(); agregarLinea()"></span>
                </div>
            </div>
            <div class="panel-formulario__pie">
                <span class="celda-secundaria">No se usa para ingresos sin situación de fondos (SSF).</span>
                <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
            </div>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Detalle CONPES <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
        </header>
        <div v-if="!arrLineas.length" class="panel-formulario__vacio">
            <strong>Sin ingresos</strong>
            <span>Agregue cada ingreso SGP que aumenta o disminuye con el panel "Agregar ingreso".</span>
        </div>
        <div v-else class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%;">Item</th>
                        <th>Tipo</th>
                        <th>Ingreso</th>
                        <th>Tercero</th>
                        <th>CC</th>
                        <th>Valor</th>
                        <th v-if="!soloLectura" style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td class="text-center">{{ index + 1 }}</td>
                        <td class="text-center"><span :class="['badge', linea.tipo == 'D' ? 'badge-danger' : 'badge-success']">{{ tiposMovimiento[linea.tipo] }}</span></td>
                        <td>{{ linea.ingreso }} - {{ linea.ingreso_nombre }}</td>
                        <td>{{ linea.tercero }}<span class="celda-secundaria d-block">{{ linea.tercero_nombre }}</span></td>
                        <td class="text-center">{{ linea.centro_costo }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.valor) }}</td>
                        <td v-if="!soloLectura" class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="quitarLinea(index)" title="Quitar">X</button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="5" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                        <td v-if="!soloLectura"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div v-show="isModalTerceros" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terceros</h5>
                    <button type="button" @click="isModalTerceros = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarTercero" v-model="strBuscarTercero" placeholder="Documento o nombre del tercero" @input="buscarConPausa()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Doble clic para escoger el tercero" @dblclick="elegirTercero(tercero)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrTerceros.length" class="text-center fw-normal">{{ isBuscandoTercero ? 'Buscando…' : 'No se encontraron terceros.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
