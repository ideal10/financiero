<?php
/**
 * The form of Crear and Editar: the header, the line being added and the
 * lines added, with the search window of accounts, sources and classifier
 * accounts.
 */
?>
    <div class="d-flex justify-between align-items-center" style="margin: 4px 0;">
        <p class="ms-2 m-0">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
        <estado-formulario :modo="strCodigo ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex flex-wrap">
        <div v-if="strCodigo" class="form-control w-15">
            <label class="form-label">Código:</label>
            <input type="text" class="text-center" :value="strCodigo" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Nombre<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strNombre" maxlength="150">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Valor de retención<span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" class="text-right" v-model="strValor" min="0" max="100" step="any">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <div class="d-flex align-items-center">
                <label for="isTerceros" class="me-2">Terceros:</label>
                <label for="isTerceros" class="form-switch"><input type="checkbox" id="isTerceros" v-model="isTerceros"><span></span></label>
            </div>
        </div>
        <div class="form-control w-15">
            <div class="d-flex align-items-center">
                <label for="isIva" class="me-2">IVA:</label>
                <label for="isIva" class="form-switch"><input type="checkbox" id="isIva" v-model="isIva"><span></span></label>
            </div>
        </div>
        <div class="form-control w-15">
            <div class="d-flex align-items-center">
                <label for="isNomina" class="me-2">Nómina:</label>
                <label for="isNomina" class="form-switch"><input type="checkbox" id="isNomina" v-model="isNomina"><span></span></label>
            </div>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Agregar detalle</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label text-nowrap">Concepto causación<span v-if="!isTerceros" class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objLinea.causacion">
                <option value="">Seleccione</option>
                <option v-for="concepto in conceptosDe('RE')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.type }} - {{ concepto.name }}</option>
            </select>
        </div>
        <div class="form-control w-25">
            <label class="form-label text-nowrap">Concepto ingresos<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objLinea.ingreso">
                <option value="">Seleccione</option>
                <option v-for="concepto in conceptosDe('RI')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.type }} - {{ concepto.name }}</option>
            </select>
        </div>
        <div class="form-control w-25">
            <label class="form-label text-nowrap">Concepto SGR:</label>
            <select v-model="objLinea.sgr">
                <option value="">Seleccione</option>
                <option v-for="concepto in conceptosDe('SR')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.type }} - {{ concepto.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">División (%)<span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" class="text-right" v-model="objLinea.porcentaje" min="0" max="100" step="any">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div v-if="!isTerceros" class="form-control w-35">
            <label class="form-label">Cuenta presupuestal<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-35" v-model="objLinea.cuenta.code" @dblclick="abrirModal('cuenta')" @change="buscarCodigo('cuenta')" title="Doble clic para buscar">
                <input type="text" :value="objLinea.cuenta.name" disabled>
            </div>
        </div>
        <div v-if="!isTerceros && objLinea.clasificador" class="form-control w-35">
            <label class="form-label">{{ objClasificadores[objLinea.clasificador] }}<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-35" v-model="objLinea.clasificadora.code" @dblclick="abrirModal('clasificadora')" @change="buscarCodigo('clasificadora')" title="Doble clic para buscar">
                <input type="text" :value="objLinea.clasificadora.name" disabled>
            </div>
        </div>
        <div v-if="!isTerceros" class="form-control w-35">
            <label class="form-label">Fuente<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-35" v-model="objLinea.fuente.code" @dblclick="abrirModal('fuente')" @change="buscarCodigo('fuente')" title="Doble clic para buscar">
                <input type="text" :value="objLinea.fuente.name" disabled>
            </div>
        </div>
        <div v-if="!isTerceros" class="form-control w-25">
            <label class="form-label text-nowrap">Sección presupuestal:</label>
            <select v-model="objLinea.seccion">
                <option value="">Seleccione</option>
                <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Destino:</label>
            <select v-model="objLinea.destino">
                <option value="">Otros</option>
                <option value="N">Nacional</option>
                <option value="D">Departamental</option>
                <option value="M">Municipal</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle</h2>
    <div class="table-responsive" style="height: auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Item</th>
                    <th>Concepto causación</th>
                    <th>Concepto ingreso</th>
                    <th>Concepto SGR</th>
                    <th>Cuenta CCPET</th>
                    <th>Sección</th>
                    <th>Fuente</th>
                    <th>Cuenta clasificadora</th>
                    <th>Destino</th>
                    <th>Porcentaje</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrLineas" :key="index">
                    <td class="text-center">{{ index + 1 }}</td>
                    <td>{{ nombreConcepto(linea.causacion, 'RE') }}</td>
                    <td>{{ nombreConcepto(linea.ingreso, 'RI') }}</td>
                    <td>{{ nombreConcepto(linea.sgr, 'SR') }}</td>
                    <td>{{ codigoNombre(linea.cuenta) }}</td>
                    <td>{{ nombreSeccion(linea.seccion) }}</td>
                    <td>{{ codigoNombre(linea.fuente) }}</td>
                    <td>{{ codigoNombre(linea.clasificadora) }}</td>
                    <td class="text-center">{{ destinos[linea.destino] ?? 'Otros' }}</td>
                    <td class="text-right">{{ linea.porcentaje }}%</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="arrLineas.splice(index, 1)">Eliminar</button></td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td colspan="11" class="text-center">Agregue al menos un detalle.</td>
                </tr>
                <tr v-else class="fw-bold bg-gray">
                    <td colspan="9" class="text-right">Total:</td>
                    <td class="text-right">{{ totalPorcentaje }}%</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>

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
                                <tr v-for="item in arrModal" :key="item.code" class="cursor-pointer" :class="{ 'fw-bold': item.type == 'A' }" @dblclick="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                        <p v-else-if="arrModal.length >= <?= \Modules\Tesoreria\RetencionPago\RetencionPagoCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran los primeros resultados; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
