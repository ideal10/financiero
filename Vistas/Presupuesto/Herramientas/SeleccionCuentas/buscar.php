<?php
/**
 * Presupuesto > Herramientas > Catálogo de cuentas de gastos / ingresos para
 * uso de la entidad: el catálogo arriba, la dependencia y los filtros, el
 * árbol de cuentas a la izquierda y el editor de auxiliares a la derecha.
 * Estilos: "Pantallas en paneles" y "Catálogo de cuentas" de css/style.css;
 * datos y métodos: assets/js/Presupuesto/Herramientas/SeleccionCuentas/seleccion_cuentas_buscar.js.
 */
headerAdmin($data);
$catalogo = $data['catalogo'] === 'ingresos' ? 'ingresos' : 'gastos';
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="catalogo" value="<?= $catalogo ?>">
    <p class="nota-ayuda">
        Por dependencia, <strong>marque las cuentas de captura con las que trabaja la entidad</strong> y, si necesita más detalle, <strong>cree sus cuentas auxiliares</strong> (por consecutivo o por CPC).
        Las cuentas y auxiliares de aquí son los que después se usan en el presupuesto inicial y en <a :href="urlCreacionRubros" target="_blank" rel="noopener">Creación de rubros</a>.
    </p>

    <nav class="opciones-tarjeta" aria-label="Catálogo">
        <a v-for="(info, codigo) in catalogos" :key="codigo" :href="info.url" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': catalogo == codigo }" :aria-current="catalogo == codigo ? 'page' : null">
            <strong>{{ info.nombre }}</strong>
            <span>{{ info.descripcion }}</span>
        </a>
    </nav>

    <section class="panel-formulario">
        <div class="panel-formulario__rejilla catalogo-cuentas__filtros">
            <div class="form-control">
                <label class="form-label">Dependencia<span class="text-danger">*</span></label>
                <select v-model="strDependencia" @change="cambiarDependencia()">
                    <option value="">Seleccione</option>
                    <option v-for="d in arrDependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Buscar</label>
                <input type="search" v-model="strBuscar" placeholder="Código o nombre de la cuenta" :disabled="!strDependencia">
            </div>
            <div class="form-control">
                <span class="form-label">Mostrar</span>
                <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                    <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                        :class="{ 'segmentado--activo': strVista == codigo }" :disabled="!strDependencia" @click="strVista = codigo">{{ nombre }}</button>
                </div>
            </div>
        </div>
    </section>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Cuentas de {{ catalogos[catalogo].corto }}</h2>
                <span v-if="strDependencia" class="panel-formulario__etiqueta">{{ intSeleccionadas }} de {{ intCaptura }} cuentas de captura en uso</span>
            </header>
            <div v-if="!strDependencia" class="panel-formulario__vacio">
                <strong>Elija la dependencia</strong>
                <span>Cada dependencia marca sus propias cuentas y tiene sus propios auxiliares.</span>
            </div>
            <div v-else class="catalogo-cuentas">
                <div v-for="cuenta in cuentasVisibles" :key="cuenta.rubro" class="catalogo-cuentas__fila"
                    :class="{ 'catalogo-cuentas__fila--grupo': cuenta.tipo == 'A', 'catalogo-cuentas__fila--auxiliar': cuenta.codigo_auxiliar, 'catalogo-cuentas__fila--activa': objCuenta && objCuenta.codigo == cuenta.codigo && !cuenta.codigo_auxiliar }"
                    :style="{ '--nivel': Math.max(0, cuenta.nivel - 1) + (cuenta.codigo_auxiliar ? 1 : 0) }">
                    <span class="catalogo-cuentas__codigo">{{ cuenta.rubro }}</span>
                    <span class="catalogo-cuentas__nombre" :title="cuenta.nombre">
                        {{ cuenta.codigo_auxiliar ? cuenta.nombre_auxiliar : cuenta.nombre }}
                        <span v-if="cuenta.codigo_auxiliar" class="badge badge-warning">Auxiliar</span>
                    </span>
                    <span class="catalogo-cuentas__acciones" v-if="cuenta.tipo == 'C'">
                        <button v-if="!cuenta.codigo_auxiliar" type="button" class="btn btn-sm" :class="cuenta.auxiliares ? 'btn-primary' : 'btn-white'" @click="abrirAuxiliares(cuenta)"
                            :title="blnPuedeEditar ? 'Ver o crear las cuentas auxiliares' : 'Ver las cuentas auxiliares'">Auxiliares{{ cuenta.auxiliares ? ' (' + cuenta.auxiliares + ')' : '' }}</button>
                        <label class="form-switch" :title="cuenta.seleccionada ? 'En uso por la entidad: clic para quitarla' : 'Clic para usarla en la entidad'">
                            <input type="checkbox" :checked="cuenta.seleccionada" :disabled="!blnPuedeEditar || objMarcando[cuenta.rubro]" @change="marcar(cuenta, $event.target.checked)"><span></span>
                        </label>
                    </span>
                </div>
                <p v-if="blnCargando" class="text-center">Cargando…</p>
                <p v-else-if="!cuentasVisibles.length" class="text-center">Ninguna cuenta coincide con la búsqueda.</p>
                <p v-else-if="cuentasFiltradas.length > cuentasVisibles.length" class="text-center celda-secundaria">
                    Se muestran {{ cuentasVisibles.length }} de {{ cuentasFiltradas.length }}: escriba en Buscar para acotar.
                </p>
            </div>
        </section>

        <section class="panel-formulario catalogo-cuentas__editor">
            <header class="panel-formulario__encabezado">
                <h2>Cuentas auxiliares</h2>
                <estado-formulario v-if="objCuenta && blnPuedeEditar" :modo="intAuxiliaresGuardados ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
            </header>
            <div v-if="!objCuenta" class="panel-formulario__vacio">
                <strong>Elija una cuenta de captura</strong>
                <span>Use el botón «Auxiliares» de la cuenta para ver o crear sus cuentas auxiliares en la dependencia.</span>
            </div>
            <template v-else>
                <div class="selector-catalogo selector-catalogo--elegido catalogo-cuentas__cuenta">
                    <span class="selector-catalogo__etiqueta">Cuenta · dependencia {{ strDependencia }}</span>
                    <span class="selector-catalogo__valor"><strong>{{ objCuenta.codigo }}</strong>{{ objCuenta.nombre }}</span>
                </div>
                <div class="form-control">
                    <span class="form-label">Código de los auxiliares</span>
                    <div class="segmentado" role="radiogroup" aria-label="Código de los auxiliares">
                        <button type="button" role="radio" :aria-checked="!blnCpc" :class="{ 'segmentado--activo': !blnCpc }" :disabled="!blnPuedeEditar" @click="cambiarCpc(false)">Consecutivo (01, 02…)</button>
                        <button type="button" role="radio" :aria-checked="blnCpc" :class="{ 'segmentado--activo': blnCpc }" :disabled="!blnPuedeEditar" @click="cambiarCpc(true)">Por CPC</button>
                    </div>
                </div>
                <ul v-if="objErroresAux.auxiliares" class="lista-errores">
                    <li v-for="(e, i) in objErroresAux.auxiliares" :key="i">{{ e }}</li>
                </ul>
                <ul v-if="arrAuxiliares.length" class="lista-rubros">
                    <li v-for="(aux, i) in arrAuxiliares" :key="aux.codigo_auxiliar" :class="{ 'lista-rubros__item--error': objErroresAux['auxiliares.' + i] }">
                        <div class="lista-rubros__cuerpo">
                            <strong>{{ objCuenta.codigo }}-{{ aux.codigo_auxiliar }}</strong>
                            <div class="form-control">
                                <input type="text" v-model="aux.nombre" :maxlength="largoNombre" placeholder="Nombre del auxiliar" :disabled="!blnPuedeEditar">
                            </div>
                            <ul v-if="objErroresAux['auxiliares.' + i]" class="lista-errores">
                                <li v-for="(e, j) in objErroresAux['auxiliares.' + i]" :key="j">{{ e }}</li>
                            </ul>
                        </div>
                        <button v-if="blnPuedeEditar" type="button" class="lista-rubros__quitar" title="Quitar el auxiliar" @click="arrAuxiliares.splice(i, 1)">✕</button>
                    </li>
                </ul>
                <div v-else class="panel-formulario__vacio">
                    <strong>La cuenta no tiene auxiliares en esta dependencia</strong>
                    <span v-if="blnPuedeEditar">Agregue uno; al guardar se crea {{ objCuenta.codigo }}-{{ blnCpc ? 'CPC' : '01' }}.</span>
                </div>
                <footer v-if="blnPuedeEditar" class="panel-formulario__pie">
                    <button type="button" class="btn btn-primary" @click="agregarAuxiliar()">{{ blnCpc ? 'Agregar por CPC' : 'Agregar auxiliar' }}</button>
                    <span class="d-flex gap-2">
                        <button type="button" class="btn btn-white" :disabled="!hayCambios" @click="abrirAuxiliares(objCuenta, true)">Descartar</button>
                        <button type="button" class="btn btn-success" :disabled="!hayCambios || blnGuardando" @click="guardarAuxiliares()">Guardar</button>
                    </span>
                </footer>
            </template>
        </section>
    </div>

    <div v-show="blnModalCpc" class="modal" @click.self="blnModalCpc = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Grupos CPC de servicios</h5>
                    <button type="button" @click="blnModalCpc = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-completo">
                            <label class="form-label">Buscar</label>
                            <input ref="buscarCpc" type="search" v-model="strBuscarCpc" placeholder="Inicio del código o parte del nombre" @input="buscarCpcConPausa()" @keyup.enter="buscarCpc(1)" @keydown.esc="blnModalCpc = false">
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Resultados: <strong>{{ intTotalCpc }}</strong> · clic en una fila para agregarla</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody>
                                <tr v-for="fila in arrCpc" :key="fila.codigo" class="cursor-pointer" :class="{ 'fila-agregada': yaTieneCpc(fila.codigo) }" @click="elegirCpc(fila)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ fila.codigo }}</td>
                                    <td>{{ fila.nombre }} <span v-if="yaTieneCpc(fila.codigo)" class="badge badge-warning">Ya agregado</span></td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrCpc.length" class="text-center">{{ blnBuscandoCpc ? 'Cargando…' : 'No hay coincidencias.' }}</p>
                    </div>
                    <div v-if="intPaginasCpc > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaCpc }} de {{ intPaginasCpc }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaCpc > 1" @click="buscarCpc(intPaginaCpc - 1)">&lt;</li>
                            <li class="active">{{ intPaginaCpc }}</li>
                            <li v-show="intPaginaCpc < intPaginasCpc" @click="buscarCpc(intPaginaCpc + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
