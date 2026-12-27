<?php
/**
 * Registro de contratos, paso Items: lo que se contrata. Son items libres o,
 * si ingresa al almacén, artículos, que también se cargan con la plantilla de
 * Excel. Solo se guarda la lista escogida. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_items.js.
 */
?>
            <div class="opciones-tarjeta" role="radiogroup" aria-label="¿Ingresa al almacén?">
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': !isAlmacen }" :aria-checked="!isAlmacen" @click="objForm.goesToWarehouse = 'N'"><strong>No ingresa al almacén</strong><span>Servicios y obras: escriba los items del contrato</span></button>
                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': isAlmacen }" :aria-checked="isAlmacen" @click="objForm.goesToWarehouse = 'S'"><strong>Ingresa al almacén</strong><span>Bienes: escoja los artículos o cárguelos de un Excel</span></button>
            </div>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isAlmacen ? 'Artículos de almacén' : 'Items del contrato' }} <span class="panel-formulario__contador">{{ listaItems.length }}</span></h2></header>
                <div class="contrato-items__nuevo">
                    <div v-if="isAlmacen" class="selector-catalogo contrato-items__articulo" :class="{ 'selector-catalogo--elegido': objArticulo.article_code }" role="button" tabindex="0"
                        @click="abrirArticulos()" @keydown.enter.prevent="abrirArticulos()" @keydown.space.prevent="abrirArticulos()">
                        <span class="selector-catalogo__etiqueta">Artículo<span class="text-danger">*</span></span>
                        <span v-if="objArticulo.article_code" class="selector-catalogo__valor"><strong>{{ objArticulo.article_code }}</strong>{{ objArticulo.description }} · {{ objArticulo.unit }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el artículo</span>
                    </div>
                    <template v-else>
                        <div class="form-control contrato-items__descripcion">
                            <label class="form-label" for="item-descripcion">Descripción<span class="text-danger">*</span></label>
                            <input id="item-descripcion" type="text" v-model="objItem.description" maxlength="300">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="item-unidad">Unidad de medida<span class="text-danger">*</span></label>
                            <input id="item-unidad" type="text" v-model="objItem.unit" maxlength="50">
                        </div>
                    </template>
                    <div class="form-control">
                        <label class="form-label" for="item-cantidad">Cantidad<span class="text-danger">*</span></label>
                        <input id="item-cantidad" type="text" class="text-right" v-model="objNueva.quantity" inputmode="decimal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-valor">Valor unitario<span class="text-danger">*</span></label>
                        <input id="item-valor" type="text" class="text-right" :value="objNueva.unitValue" inputmode="decimal" placeholder="0.00" @input="escribirValorItem($event)" @keyup.enter="agregarItem()">
                    </div>
                    <div class="contrato-items__subtotal"><span class="celda-secundaria">Subtotal</span><strong>${{ $formatNumber(subtotal(objNueva)) }}</strong></div>
                    <button type="button" class="btn btn-primary" @click="agregarItem()">{{ isAlmacen ? 'Agregar artículo' : 'Agregar item' }}</button>
                </div>
<?php
$quitable = true;
require __DIR__.'/_lista_items.php';
?>
                <div v-if="isAlmacen" class="panel-formulario__pie">
                    <span class="celda-secundaria">Para cargar muchos artículos: descargue la plantilla, llénela y cárguela. Reemplaza la lista.</span>
                    <div class="contrato-items__plantilla">
                        <button type="button" class="btn btn-white" @click="descargarPlantilla()">Descargar plantilla</button>
                        <input type="file" ref="plantilla" aria-label="Plantilla llena" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                        <button type="button" class="btn btn-primary" @click="cargarPlantilla()">Cargar plantilla</button>
                    </div>
                </div>
            </section>
