<?php
/**
 * El concepto y sus cuentas, con la ventana para agregarlas: va en Crear y Ver.
 * Datos y métodos: assets/js/Informes/Contabilidad/exogena_conceptos.js.
 */
?>
        <div v-show="isModalCuentas" class="modal">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Agregar cuentas contables</h5>
                        <button type="button" @click="isModalCuentas = false" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-control">
                            <input type="search" ref="buscarCuenta" placeholder="Código o nombre" aria-label="Buscar cuenta por código o nombre" v-model="strBuscarCuenta">
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead><tr class="text-center"><th style="width: 1%">Cuenta</th><th>Nombre</th><th style="width: 1%"></th></tr></thead>
                                <tbody>
                                    <tr v-for="cuenta in arrCuentasVisibles" :key="cuenta.code" class="cursor-pointer" title="Doble clic para agregarla" @dblclick="agregarCuenta(cuenta)">
                                        <td>{{ cuenta.code }}</td>
                                        <td>{{ cuenta.name }}</td>
                                        <td @dblclick.stop>
                                            <span v-if="estaAgregada(cuenta.code)" class="badge badge-success">Agregada</span>
                                            <button v-else type="button" class="btn btn-sm btn-primary" :aria-label="'Agregar la cuenta ' + cuenta.code" @click="agregarCuenta(cuenta)">Agregar</button>
                                        </td>
                                    </tr>
                                    <tr v-if="!arrCuentasVisibles.length"><td colspan="3" class="text-center">No se encontraron cuentas.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-if="arrCuentasFiltradas.length > arrCuentasVisibles.length" class="celda-secundaria">Se muestran {{ arrCuentasVisibles.length }} de {{ arrCuentasFiltradas.length }}: escriba más para encontrar la suya.</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Concepto</h2></header>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="formato">Formato<span class="text-danger">*</span></label>
                                <select id="formato" v-model="objForm.formato" :disabled="!isEditable" @change="objForm.codigo = ''">
                                    <option value="">Seleccione</option>
                                    <option v-if="objForm.formato && !arrFormatos.some((formato) => formato.code === objForm.formato)" :value="objForm.formato">{{ objForm.formato }} - (inactivo o eliminado)</option>
                                    <option v-for="formato in arrFormatos" :key="formato.code" :value="formato.code">{{ formato.code }} - {{ formato.name }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="codigo">Concepto<span class="text-danger">*</span></label>
                                <select id="codigo" v-model="objForm.codigo" :disabled="!isEditable || !objForm.formato">
                                    <option value="">{{ objForm.formato ? 'Seleccione' : 'Escoja primero el formato' }}</option>
                                    <option v-if="objForm.codigo && !arrConceptosFormato.some((concepto) => concepto.code === objForm.codigo)" :value="objForm.codigo">{{ objForm.codigo }} - (inactivo o eliminado)</option>
                                    <option v-for="concepto in arrConceptosFormato" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                                </select>
                            </div>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>{{ isEditable ? 'Para guardar' : 'Qué toma cada cuenta' }}</h2></header>
                        <p class="celda-secundaria">Cada cuenta suma los movimientos del año de todas las que empiezan por su código. Saldo suma además lo que el tercero traía de años anteriores.</p>
<?php require dirname(__DIR__).'/_resumen_guardar.php'; ?>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Cuentas contables <span class="panel-formulario__contador">{{ objForm.cuentas.length }}</span></h2>
                        <button v-if="isEditable" type="button" class="btn btn-md btn-primary" @click="abrirCuentas()">Agregar cuentas</button>
                    </header>
                    <p v-if="!objForm.cuentas.length" class="panel-formulario__vacio">Todavía no tiene cuentas.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Cuenta</th>
                                    <th>Nombre</th>
                                    <th style="width: 25%">Valor que toma</th>
                                    <th v-if="isEditable" style="width: 1%">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, i) in objForm.cuentas" :key="linea.cuenta">
                                    <td>{{ linea.cuenta }}</td>
                                    <td>{{ linea.nombre }}</td>
                                    <td>
                                        <div class="form-control p-0">
                                            <select v-model.number="linea.tipo" :disabled="!isEditable" :aria-label="'Valor que toma la cuenta ' + linea.cuenta">
                                                <option :value="0" disabled>Seleccione</option>
                                                <option v-for="tipo in arrTipos" :key="tipo.code" :value="tipo.code">{{ tipo.name }}</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td v-if="isEditable"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar la cuenta ' + linea.cuenta" @click="objForm.cuentas.splice(i, 1)">Quitar</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
