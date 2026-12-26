<?php
/**
 * El formulario de Crear y de Ver mientras nada use el PAA: los datos y los
 * valores a la izquierda, los códigos UNSPSC y su buscador a la derecha.
 */
$isNew ??= $data['tipo_pagina'] === 1; // La solicitud de modificación también lo usa, sobre un PAA que ya existe.
?>
    <div class="paneles-formulario">
        <div class="pantalla-paneles">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Datos generales</h2></header>
                <div class="panel-formulario__rejilla">
<?php if ($isNew) { ?>
                    <div class="form-control">
                        <label class="form-label" for="paa-vigencia">Vigencia<span class="text-danger">*</span></label>
                        <select id="paa-vigencia" v-model="strVigencia">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                        </select>
                    </div>
<?php } else { ?>
                    <div class="formulario-fila campo-ancho">
<?php } ?>
                    <div class="form-control campo-lg">
                        <label class="form-label" for="paa-creacion">Fecha de creación<span class="text-danger">*</span></label>
                        <input id="paa-creacion" type="date" class="text-center" v-model="objForm.registered_on">
                    </div>
                    <div class="form-control campo-lg">
                        <label class="form-label" for="paa-inicio">Fecha estimada de inicio<span class="text-danger">*</span></label>
                        <input id="paa-inicio" type="date" class="text-center" v-model="objForm.start_date">
                    </div>
                    <div class="form-control campo-md">
                        <label class="form-label" for="paa-meses">Duración en meses<span class="text-danger">*</span></label>
                        <input id="paa-meses" type="number" class="text-center" min="0" max="9999" step="1" v-model="objForm.months">
                    </div>
                    <div class="form-control campo-md">
                        <label class="form-label" for="paa-dias">Duración en días</label>
                        <input id="paa-dias" type="number" class="text-center" min="0" max="9999" step="1" v-model="objForm.days">
                    </div>
<?php if (! $isNew) { ?>
                    </div>
<?php } ?>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="paa-modalidad">Modalidad de selección<span class="text-danger">*</span></label>
                        <select id="paa-modalidad" v-model="objForm.method">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="modalidad in arrModalidades" :key="modalidad.code" :value="modalidad.code">{{ modalidad.code }} - {{ modalidad.label }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="paa-fuente">Fuente de los recursos<span class="text-danger">*</span></label>
                        <select id="paa-fuente" v-model="objForm.source">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="fuente in arrFuentes" :key="fuente.code" :value="fuente.code">{{ fuente.code }} - {{ fuente.label }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="paa-descripcion">Descripción<span class="text-danger">*</span> <span class="celda-secundaria">{{ objForm.description.length }}/800</span></label>
                        <textarea id="paa-descripcion" class="form-textarea" rows="3" maxlength="800" v-model="objForm.description"></textarea>
                    </div>
                </div>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Valores y vigencias futuras</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <label class="form-label" for="paa-total">Valor total estimado<span class="text-danger">*</span></label>
                        <label class="campo-moneda">
                            <span>$</span>
                            <input id="paa-total" type="text" inputmode="decimal" placeholder="0.00" :value="objForm.total" @input="objForm.total = enMiles($event)">
                        </label>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="paa-vigente">Valor en la vigencia<span class="text-danger">*</span></label>
                        <label class="campo-moneda">
                            <span>$</span>
                            <input id="paa-vigente" type="text" inputmode="decimal" placeholder="0.00" :value="objForm.current_year" @input="objForm.current_year = enMiles($event)">
                        </label>
                    </div>
                    <div class="form-control">
                        <span class="form-label">¿Requiere vigencias futuras?<span class="text-danger">*</span></span>
                        <div class="segmentado" role="radiogroup" aria-label="Requiere vigencias futuras">
                            <button v-for="opcion in ['No', 'Si']" :key="opcion" type="button" role="radio" :aria-checked="objForm.future_years === opcion"
                                :class="{ 'segmentado--activo': objForm.future_years === opcion }" @click="elegirFuturas(opcion)">{{ opcion === 'Si' ? 'Sí' : 'No' }}</button>
                        </div>
                    </div>
                    <div v-if="objForm.future_years === 'Si'" class="form-control">
                        <label class="form-label" for="paa-futuras">Estado de las vigencias futuras<span class="text-danger">*</span></label>
                        <select id="paa-futuras" v-model="objForm.future_status">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="estado in arrEstados.filter((estado) => estado !== 'NA')" :key="estado" :value="estado">{{ estado }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Responsable</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="paa-responsable">Nombre<span class="text-danger">*</span></label>
                        <input id="paa-responsable" type="text" maxlength="255" v-model="objForm.responsible_name">
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="paa-cargo">Cargo</label>
                        <input id="paa-cargo" type="text" maxlength="255" v-model="objForm.responsible_position">
                    </div>
                </div>
            </section>
        </div>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Códigos UNSPSC<span class="text-danger">*</span></h2>
                <span class="panel-formulario__contador">{{ arrCodigos.length }}</span>
            </header>
            <div class="selector-catalogo" role="button" tabindex="0" @click="abrirProductos()" @keyup.enter="abrirProductos()">
                <span class="selector-catalogo__etiqueta">Agregar código</span>
                <span class="selector-catalogo__vacio">Clic para buscar por código o nombre</span>
            </div>
            <ul v-if="arrCodigos.length" class="lista-rubros">
                <li v-for="(producto, index) in arrCodigos" :key="producto.code">
                    <div class="lista-rubros__cuerpo">
                        <strong>{{ producto.code }}</strong>
                        <span class="celda-secundaria">{{ producto.name || 'No existe en el catálogo' }}</span>
                    </div>
                    <button type="button" class="lista-rubros__quitar" title="Quitar el código" @click="arrCodigos.splice(index, 1)">✕</button>
                </li>
            </ul>
            <div v-else class="panel-formulario__vacio">
                <strong>Todavía no hay códigos</strong>
                <span>Agregue por lo menos uno.</span>
            </div>
        </section>
    </div>

    <div v-show="blnModal" class="modal" @click.self="blnModal = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar códigos UNSPSC</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="paa-buscar-producto">Buscar</label>
                            <input id="paa-buscar-producto" ref="buscarModal" type="search" v-model="strBuscar" placeholder="Código o nombre" @input="buscarConPausa()" @keydown.esc="blnModal = false">
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Clic en una fila para agregarla. Se muestran hasta 50 resultados.</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody>
                                <tr v-for="producto in arrProductos" :key="producto.code" class="cursor-pointer" :class="{ 'fila-seleccionada': tieneCodigo(producto.code) }" @click="agregarCodigo(producto)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ producto.code }}</td>
                                    <td>{{ producto.name }}</td>
                                    <td class="text-center text-nowrap" style="width: 1%;"><span v-if="tieneCodigo(producto.code)" class="badge badge-success">Agregado</span></td>
                                </tr>
                                <tr v-if="!arrProductos.length"><td colspan="3" class="text-center">{{ blnBuscando ? 'Buscando…' : 'Ningún código coincide.' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
