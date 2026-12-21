<?php
/**
 * The form of Crear and Editar: the header of the code, then either the one
 * line and the sources of a simple code or the lines of a compound one, with
 * the search window of accounts, sources and classifier accounts.
 */
?>
    <div class="d-flex justify-between align-items-center" style="margin: 4px 0;">
        <p class="ms-2 m-0">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
        <estado-formulario :modo="strCodigo ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15" style="min-width: 150px;">
            <label class="form-label">Código:</label>
            <div v-if="strCodigo" class="d-flex">
                <button type="button" class="btn btn-primary" :disabled="!objVecinos.previous" @click="irA(objVecinos.previous)" title="Anterior">&lt;</button>
                <input type="text" class="text-center" :value="strCodigo" disabled>
                <button type="button" class="btn btn-primary" :disabled="!objVecinos.next" @click="irA(objVecinos.next)" title="Siguiente">&gt;</button>
            </div>
            <input v-else type="text" class="text-center" :value="strSiguiente" disabled title="Se asigna al guardar">
        </div>
        <div class="form-control" style="flex: 1; width: auto; min-width: 250px;">
            <label class="form-label">Nombre del ingreso<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="objCabecera.nombre" maxlength="200">
        </div>
        <div class="form-control w-15" style="min-width: 130px;">
            <label class="form-label">Precio venta:</label>
            <input type="number" class="text-right" v-model="objCabecera.precio" min="0" step="any">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Tipo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-if="strTipoGuardado === 'S'" v-model="objCabecera.tipo" @change="cambiarTipo">
                <option value="S">Simple</option>
                <option value="C">Compuesto</option>
            </select>
            <input v-else type="text" value="Compuesto" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Terceros<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objCabecera.tercero">
                <option value="" disabled>Seleccione</option>
                <option value="1">Si</option>
                <option value="2">No</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Destino<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objCabecera.destino">
                <option v-if="!(objCabecera.destino in objDestinos)" :value="objCabecera.destino" disabled>Seleccione</option>
                <option v-for="(nombre, codigo) in objDestinos" :key="codigo" :value="codigo">{{ nombreDestino(codigo) }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Tipo ingreso<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objCabecera.tipo_ingreso">
                <option v-if="!(objCabecera.tipo_ingreso in objTiposIngreso)" :value="objCabecera.tipo_ingreso" disabled>Seleccione</option>
                <option v-for="(nombre, codigo) in objTiposIngreso" :key="codigo" :value="codigo">{{ nombre }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Contabilizar liquidación<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objCabecera.contabilizar">
                <option v-if="!['S', 'N'].includes(objCabecera.contabilizar)" :value="objCabecera.contabilizar" disabled>Seleccione</option>
                <option value="S">Si</option>
                <option value="N">No</option>
            </select>
        </div>
        <div v-if="objCabecera.tercero === '2'" class="form-control w-15">
            <label class="form-label">¿Afecta presupuesto?<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objCabecera.presupuesto" @change="cambiarPresupuesto">
                <option value="1">No</option>
                <option value="2">Si</option>
            </select>
        </div>
    </div>

    <template v-if="objCabecera.tipo === 'S'">
        <h2 class="titulos m-0 mt-1">Detalle</h2>
        <div class="d-flex flex-wrap align-items-end">
<?php require __DIR__.'/_linea.php'; ?>
        </div>
        <template v-if="isPresupuestal">
            <h2 class="titulos m-0 mt-2">Fuentes ({{ arrFuentes.length }})<span class="text-danger fw-bolder">*</span></h2>
            <div class="d-flex flex-wrap align-items-end">
                <div class="form-control w-25">
                    <label class="form-label">Fuente:</label>
                    <div class="d-flex">
                        <input type="text" class="colordobleclik w-40" v-model="objFuente.code" @dblclick="abrirModal('fuente', 'simple')" @change="buscarFuenteSimple()" title="Doble clic para buscar">
                        <input type="text" :value="objFuente.name" :title="objFuente.name" disabled>
                    </div>
                </div>
                <div class="form-control justify-end" style="width: auto;">
                    <button type="button" class="btn btn-primary" @click="agregarFuente()">Agregar</button>
                </div>
            </div>
            <div class="table-responsive overflow-auto" style="flex: 1 1 0; height: auto; max-height: none; min-height: min(10rem, 20vh);">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 20%;">Código</th>
                            <th>Nombre</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(fuente, index) in arrFuentes" :key="fuente.code">
                            <td>{{ fuente.code }}</td>
                            <td>{{ fuente.name }}</td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="arrFuentes.splice(index, 1)">Eliminar</button></td>
                        </tr>
                        <tr v-if="!arrFuentes.length">
                            <td colspan="3" class="text-center">Agregue al menos una fuente.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </template>

    <template v-else>
        <h2 class="titulos m-0 mt-1">Agregar detalle</h2>
        <div class="d-flex flex-wrap align-items-end">
<?php require __DIR__.'/_linea.php'; ?>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle ({{ arrLineas.length }})</h2>
        <div class="table-responsive overflow-auto" style="flex: 1 1 0; height: auto; max-height: none; min-height: min(12rem, 25vh);">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Cuenta CCPET</th>
                        <th>Sección presupuestal</th>
                        <th>Fuente</th>
                        <th>Concepto</th>
                        <th>Cuenta clasificadora</th>
                        <th>Porcentaje</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td>{{ conNombre(linea.cuenta) }}</td>
                        <td>{{ nombreSeccion(linea.seccion) }}</td>
                        <td>{{ conNombre(linea.fuente) }}</td>
                        <td>{{ nombreConcepto(linea.concepto) }}</td>
                        <td>{{ conNombre(linea.clasificadora) }}</td>
                        <td class="text-right">{{ linea.porcentaje }}%</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="eliminar(index)">Eliminar</button></td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="7" class="text-center">Agregue al menos un detalle.</td>
                    </tr>
                </tbody>
                <tfoot v-if="arrLineas.length">
                    <tr class="fw-bold">
                        <td colspan="5" class="text-right">Total:</td>
                        <td class="text-right">{{ totalPorcentaje }}%</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </template>

    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.code" class="cursor-pointer" :class="{ 'fw-bold': item.selectable === false }" @dblclick="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                        <p v-else-if="arrModal.length >= <?= \Modules\Tesoreria\OtrosTributos\IngresoCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran los primeros resultados; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
