<?php
/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de ingresos / de
 * gastos: lo que se captura arriba (vigencia, dependencia, vigencia del
 * gasto, situación de fondos) con su total, las cuentas de la dependencia a
 * la izquierda, las fuentes de la cuenta elegida a la derecha y el valor (en
 * ingresos, con sus atributos CUIPO) en un modal. Estilos: "Pantallas en
 * paneles", "Catálogo de cuentas" e "Inicial de ingresos y gastos" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_captura.js.
 */
headerAdmin($data);
$catalogo = $data['catalogo'] === 'gastos' ? 'gastos' : 'ingresos';
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="catalogo" value="<?= $catalogo ?>">
    <p class="nota-ayuda">
        Las cuentas son las que la dependencia marcó en el <a :href="urlCatalogo" target="_blank" rel="noopener">Catálogo de cuentas de {{ catalogo }}</a>;
        si falta una, márquela allí. Elija una cuenta de captura y luego la fuente para escribir su valor inicial<template v-if="esIngresos"> y sus atributos CUIPO</template>.
    </p>
    <p v-if="strFinalizado" class="nota-ayuda nota-ayuda--alerta">{{ strFinalizado }}</p>

    <section class="panel-formulario">
        <div class="panel-formulario__rejilla">
            <div class="form-control">
                <label class="form-label" for="captura-vigencia">Vigencia<span class="text-danger">*</span></label>
                <select id="captura-vigencia" v-model="objFiltro.vigencia" @change="cambiarFiltro()">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </div>
            <div class="form-control campo-doble">
                <label class="form-label" for="captura-dependencia">Dependencia<span class="text-danger">*</span></label>
                <select id="captura-dependencia" v-model="objFiltro.dependencia" @change="cambiarFiltro()">
                    <option value="">Seleccione</option>
                    <option v-for="d in arrDependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="captura-vigencia-gasto">Vigencia del gasto<span class="text-danger">*</span></label>
                <select id="captura-vigencia-gasto" v-model="objFiltro.vigencia_gasto" @change="cambiarFiltro()">
                    <option v-for="v in arrVigenciasGasto" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-doble">
                <span class="form-label">Situación de fondos<span class="text-danger">*</span></span>
                <div class="segmentado" role="radiogroup" aria-label="Situación de fondos">
                    <button v-for="(nombre, codigo) in mediosPago" :key="codigo" type="button" role="radio" :aria-checked="objFiltro.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltro.medio_pago == codigo }" @click="objFiltro.medio_pago = codigo; cambiarFiltro()">{{ nombre }}</button>
                </div>
            </div>
        </div>
        <div v-if="objFiltro.dependencia" class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': floTotal != 0 }">
                <span>Total capturado</span>
                <strong>${{ formato(floTotal) }}</strong>
                <span class="celda-secundaria">{{ mediosPago[objFiltro.medio_pago] }} · vigencia del gasto {{ objFiltro.vigencia_gasto }}</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Cuentas de captura con valor</span>
                <strong>{{ intCapturaConValor }} de {{ intCaptura }}</strong>
            </div>
        </div>
    </section>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Cuentas de {{ catalogo }}</h2>
                <span v-if="objFiltro.dependencia" class="panel-formulario__etiqueta">Dependencia {{ objFiltro.dependencia }}</span>
            </header>
            <div v-if="!objFiltro.dependencia" class="panel-formulario__vacio">
                <strong>Elija la dependencia</strong>
                <span>Cada dependencia captura en sus propias cuentas.</span>
            </div>
            <template v-else>
                <div class="captura-ingresos__herramientas">
                    <div class="form-control">
                        <label class="form-label" for="captura-buscar">Buscar</label>
                        <input id="captura-buscar" type="search" v-model="strBuscar" placeholder="Código o nombre de la cuenta">
                    </div>
                    <div class="form-control">
                        <span class="form-label">Mostrar</span>
                        <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                            <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                                :class="{ 'segmentado--activo': strVista == codigo }" @click="strVista = codigo">{{ nombre }}</button>
                        </div>
                    </div>
                </div>
                <div class="catalogo-cuentas">
                    <div v-for="cuenta in cuentasVisibles" :key="cuenta.codigo" class="catalogo-cuentas__fila captura-ingresos__cuenta"
                        :class="{ 'catalogo-cuentas__fila--grupo': cuenta.tipo == 'A', 'catalogo-cuentas__fila--activa': objCuenta && objCuenta.codigo == cuenta.codigo, 'cursor-pointer': cuenta.tipo == 'C' }"
                        :style="{ '--nivel': Math.max(0, cuenta.nivel - 1) }"
                        :tabindex="cuenta.tipo == 'C' ? 0 : null" @click="elegirCuenta(cuenta)" @keyup.enter="elegirCuenta(cuenta)">
                        <span class="catalogo-cuentas__codigo">{{ cuenta.codigo }}</span>
                        <span class="catalogo-cuentas__nombre" :title="cuenta.nombre">{{ cuenta.nombre }}</span>
                        <span class="captura-ingresos__valor" :class="{ 'celda-secundaria': cuenta.valor == 0 }">${{ formato(cuenta.valor) }}</span>
                    </div>
                    <p v-if="blnCargando" class="text-center">Cargando…</p>
                    <div v-else-if="!arrCuentas.length" class="panel-formulario__vacio">
                        <strong>La dependencia no tiene cuentas de {{ catalogo }}</strong>
                        <span>Márquelas en el <a :href="urlCatalogo" target="_blank" rel="noopener">Catálogo de cuentas de {{ catalogo }}</a> y vuelva a elegir la dependencia.</span>
                    </div>
                    <p v-else-if="!cuentasVisibles.length" class="text-center">Ninguna cuenta coincide.</p>
                </div>
            </template>
        </section>

        <section class="panel-formulario catalogo-cuentas__editor">
            <header class="panel-formulario__encabezado">
                <h2>Valor por fuente</h2>
                <span v-if="objCuenta" class="panel-formulario__etiqueta">${{ formato(floTotalFuentes) }}</span>
            </header>
            <div v-if="!objCuenta" class="panel-formulario__vacio">
                <strong>Elija una cuenta de captura</strong>
                <span>Haga clic en una cuenta que no sea de agrupación para ver y escribir su valor en cada fuente.</span>
            </div>
            <template v-else>
                <div class="selector-catalogo selector-catalogo--elegido">
                    <span class="selector-catalogo__etiqueta">Cuenta</span>
                    <span class="selector-catalogo__valor"><strong>{{ objCuenta.codigo }}</strong>{{ objCuenta.nombre }}</span>
                </div>
                <div class="captura-ingresos__herramientas">
                    <div class="form-control">
                        <label class="form-label" for="captura-buscar-fuente">Buscar fuente</label>
                        <input id="captura-buscar-fuente" type="search" v-model="strBuscarFuente" placeholder="Código o nombre">
                    </div>
                    <div class="form-control">
                        <span class="form-label">Mostrar</span>
                        <div class="segmentado" role="radiogroup" aria-label="Fuentes">
                            <button v-for="(nombre, codigo) in vistasFuente" :key="codigo" type="button" role="radio" :aria-checked="strVistaFuente == codigo"
                                :class="{ 'segmentado--activo': strVistaFuente == codigo }" @click="strVistaFuente = codigo">{{ nombre }}</button>
                        </div>
                    </div>
                </div>
                <div class="catalogo-cuentas captura-ingresos__fuentes">
                    <div v-for="fuente in fuentesVisibles" :key="fuente.codigo" class="catalogo-cuentas__fila captura-ingresos__cuenta cursor-pointer" tabindex="0"
                        @click="abrirFuente(fuente)" @keyup.enter="abrirFuente(fuente)" :title="blnPuedeEditar ? 'Escribir el valor' : 'Ver el valor'">
                        <span class="catalogo-cuentas__codigo">{{ fuente.codigo }}</span>
                        <span class="catalogo-cuentas__nombre">{{ fuente.nombre }}</span>
                        <span class="captura-ingresos__valor" :class="{ 'celda-secundaria': fuente.valor == 0 }">${{ formato(fuente.valor) }}</span>
                    </div>
                    <p v-if="blnCargandoFuentes" class="text-center">Cargando…</p>
                    <div v-else-if="!fuentesVisibles.length" class="panel-formulario__vacio">
                        <template v-if="strVistaFuente == 'con_valor' && !strBuscarFuente">
                            <strong>La cuenta no tiene valor en ninguna fuente</strong>
                            <span>Pase a «Todas» y elija la fuente para escribir su valor.</span>
                        </template>
                        <span v-else>Ninguna fuente coincide.</span>
                    </div>
                </div>
            </template>
        </section>
    </div>

    <div v-show="blnModalValor" class="modal" @click.self="cerrarValor()">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ esIngresos ? 'Valor inicial y atributos' : 'Valor inicial' }}</h5>
                    <button type="button" @click="cerrarValor()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body" v-if="objCuenta && objFuente">
                    <dl class="datos-rubro">
                        <div><dt>Cuenta</dt><dd>{{ objCuenta.codigo }} {{ objCuenta.nombre }}</dd></div>
                        <div><dt>Fuente</dt><dd>{{ objFuente.codigo }} {{ objFuente.nombre }}</dd></div>
                        <div><dt>Dependencia · vigencia</dt><dd>{{ objFiltro.dependencia }} · {{ objFiltro.vigencia }}</dd></div>
                        <div><dt>Vigencia del gasto · situación</dt><dd>{{ objFiltro.vigencia_gasto }} · {{ objFiltro.medio_pago }}</dd></div>
                    </dl>

                    <p class="panel-formulario__paso panel-formulario__paso--simple">Valor inicial</p>
                    <div class="form-control">
                        <label class="campo-moneda">
                            <span>$</span>
                            <input ref="valor" type="text" v-model="objEdicion.valor" inputmode="decimal" placeholder="0.00" aria-label="Valor inicial"
                                :disabled="!blnPuedeEditar" @input="escribirValor()" @keyup.enter="guardar()">
                        </label>
                        <small v-if="objErrores.valor" class="text-danger">{{ objErrores.valor[0] }}</small>
                    </div>

                    <template v-if="esIngresos">
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Atributos CUIPO</p>
                    <p class="celda-secundaria captura-ingresos__nota">Son de la cuenta y la fuente en la dependencia: valen para todas las vigencias y situaciones de fondos.</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="captura-detalle">Detalle sectorial<span class="text-danger">*</span></label>
                            <select id="captura-detalle" v-model="objEdicion.detalle_sectorial" :disabled="!blnPuedeEditar">
                                <option v-for="item in arrDetallesSectorial" :key="item.codigo" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                            </select>
                            <small v-if="objErrores.detalle_sectorial" class="text-danger">{{ objErrores.detalle_sectorial[0] }}</small>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="captura-politica">Política pública<span class="text-danger">*</span></label>
                            <select id="captura-politica" v-model="objEdicion.politica_publica" :disabled="!blnPuedeEditar">
                                <option value="1">Sin definir</option>
                                <option v-for="item in arrPoliticasPublicas" :key="item.codigo" :value="item.codigo">{{ item.nombre }}</option>
                            </select>
                            <small v-if="objErrores.politica_publica" class="text-danger">{{ objErrores.politica_publica[0] }}</small>
                        </div>
                        <div class="form-control campo-ancho">
                            <span class="form-label">Destinación específica</span>
                            <div class="segmentado" role="radiogroup" aria-label="Destinación específica">
                                <button v-for="(nombre, codigo) in { N: 'No', S: 'Sí, por norma' }" :key="codigo" type="button" role="radio" :aria-checked="objEdicion.destinacion_especifica == codigo"
                                    :class="{ 'segmentado--activo': objEdicion.destinacion_especifica == codigo }" :disabled="!blnPuedeEditar" @click="objEdicion.destinacion_especifica = codigo">{{ nombre }}</button>
                            </div>
                        </div>
                        <template v-if="objEdicion.destinacion_especifica == 'S'">
                            <div class="form-control">
                                <label class="form-label" for="captura-tipo-norma">Tipo de norma<span class="text-danger">*</span></label>
                                <select id="captura-tipo-norma" v-model="objEdicion.tipo_norma" :disabled="!blnPuedeEditar">
                                    <option value="">Seleccione</option>
                                    <option v-for="item in tiposNorma" :key="item.codigo" :value="item.codigo">{{ item.nombre }}</option>
                                </select>
                                <small v-if="objErrores.tipo_norma" class="text-danger">{{ objErrores.tipo_norma[0] }}</small>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="captura-numero-norma">Número<span class="text-danger">*</span></label>
                                <input id="captura-numero-norma" type="text" v-model="objEdicion.numero_norma" maxlength="500" :disabled="!blnPuedeEditar">
                                <small v-if="objErrores.numero_norma" class="text-danger">{{ objErrores.numero_norma[0] }}</small>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="captura-fecha-norma">Fecha<span class="text-danger">*</span></label>
                                <input id="captura-fecha-norma" type="date" v-model="objEdicion.fecha_norma" :disabled="!blnPuedeEditar">
                                <small v-if="objErrores.fecha_norma" class="text-danger">{{ objErrores.fecha_norma[0] }}</small>
                            </div>
                        </template>
                        <div class="form-control campo-ancho">
                            <span class="form-label">Tercero oficial (CUIN)</span>
                            <div class="captura-ingresos__tercero">
                                <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objTercero }">
                                    <span class="selector-catalogo__valor" v-if="objTercero"><strong>{{ objTercero.nit }}</strong>{{ objTercero.nombre }}</span>
                                    <span class="selector-catalogo__valor" v-else>Sin tercero oficial</span>
                                </div>
                                <template v-if="blnPuedeEditar">
                                    <button type="button" class="btn btn-white" @click="abrirTerceros()">{{ objTercero ? 'Cambiar' : 'Buscar' }}</button>
                                    <button v-if="objTercero" type="button" class="btn btn-white" @click="objTercero = null">Quitar</button>
                                </template>
                            </div>
                            <small v-if="objErrores.id_entidad" class="text-danger">{{ objErrores.id_entidad[0] }}</small>
                        </div>
                    </div>
                    </template>
                </div>
                <div class="modal-footer d-flex justify-end gap-2 p-1">
                    <button type="button" class="btn btn-white" @click="cerrarValor()">{{ blnPuedeEditar ? 'Cancelar' : 'Cerrar' }}</button>
                    <button v-if="blnPuedeEditar" type="button" class="btn btn-success" :disabled="blnGuardando" @click="guardar()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <div v-if="esIngresos" v-show="blnModalTerceros" class="modal" @click.self="blnModalTerceros = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terceros oficiales (CUIN)</h5>
                    <button type="button" @click="blnModalTerceros = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="captura-buscar-tercero">Buscar</label>
                        <input id="captura-buscar-tercero" ref="buscarTercero" type="search" v-model="strBuscarTercero" placeholder="NIT o nombre"
                            @input="buscarTercerosConPausa()" @keyup.enter="buscarTerceros(1)" @keydown.esc="blnModalTerceros = false">
                    </div>
                    <div class="resumen-busqueda"><span>Resultados: <strong>{{ intTotalTerceros }}</strong> · clic en una fila para elegirla</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.id_entidad" class="cursor-pointer" @click="elegirTercero(tercero)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ tercero.nit }}</td>
                                    <td>{{ tercero.nombre }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrTerceros.length" class="text-center">{{ blnBuscandoTerceros ? 'Cargando…' : 'No hay coincidencias.' }}</p>
                    </div>
                    <div v-if="intPaginasTerceros > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaTerceros }} de {{ intPaginasTerceros }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaTerceros > 1" @click="buscarTerceros(intPaginaTerceros - 1)">&lt;</li>
                            <li class="active">{{ intPaginaTerceros }}</li>
                            <li v-show="intPaginaTerceros < intPaginasTerceros" @click="buscarTerceros(intPaginaTerceros + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
