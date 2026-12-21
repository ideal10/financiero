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
            <input type="text" v-model="strNombre" maxlength="200">
        </div>
        <div class="form-control w-10" style="min-width: 110px;">
            <label class="form-label">Tipo:</label>
            <input type="text" value="Compuesto" disabled>
        </div>
        <div class="form-control w-10" style="min-width: 90px;">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia || 'Sin vigencia'" disabled>
        </div>
    </div>
    <p v-if="!strVigencia" class="text-danger fw-normal m-0 ms-2" style="font-size: 12px;">Sin vigencia asignada: no podrá guardar.</p>
    <p v-else-if="strCodigo && strVigenciaGuardada && strVigencia < strVigenciaGuardada" class="text-danger fw-normal m-0 ms-2" style="font-size: 12px;"
        :title="'La contabilidad seguirá usando la vigencia ' + strVigenciaGuardada">
        Detalle de la vigencia {{ strVigenciaGuardada }} (la que usa la contabilidad); se guardará en {{ strVigencia }} y no cambiará lo que se contabiliza.
    </p>
    <p v-else-if="strCodigo && strVigencia !== strVigenciaGuardada" class="fw-normal m-0 ms-2" style="font-size: 12px;">
        Detalle de la vigencia {{ strVigenciaGuardada || 'sin vigencia' }}; se guardará en {{ strVigencia }}, que pasa a ser la que usa la contabilidad.
    </p>

    <h2 class="titulos m-0 mt-1">Agregar detalle</h2>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control w-25">
            <label class="form-label">Concepto contable<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objLinea.concepto">
                <option value="">Seleccione</option>
                <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
            </select>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Cuenta presupuestal:</label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-40" v-model="objLinea.cuenta.code" @dblclick="abrirModal('cuenta')" @change="buscarCodigo('cuenta')" title="Doble clic para buscar">
                <input type="text" :value="objLinea.cuenta.name" :title="objLinea.cuenta.name" disabled>
            </div>
        </div>
        <div v-if="objLinea.clasificador" class="form-control w-15">
            <label class="form-label text-nowrap">{{ objClasificadores[objLinea.clasificador] }}:</label>
            <input type="text" class="colordobleclik" v-model="objLinea.clasificadora.code" @dblclick="abrirModal('clasificadora')" @change="buscarCodigo('clasificadora')" :title="objLinea.clasificadora.name || 'Doble clic para buscar'">
        </div>
        <div v-if="objLinea.cuenta.code" class="form-control w-10">
            <label class="form-label">Fuente:</label>
            <input type="text" class="colordobleclik" v-model="objLinea.fuente.code" @dblclick="abrirModal('fuente')" @change="buscarCodigo('fuente')" :title="objLinea.fuente.name || 'Doble clic para buscar'">
        </div>
        <div class="form-control w-10">
            <label class="form-label">Porcentaje<span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" class="text-right" v-model="objLinea.porcentaje" min="0" step="any">
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="agregar()">Agregar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle ({{ arrLineas.length }})</h2>
    <div class="table-responsive overflow-auto" style="flex: 1 1 0; height: auto; max-height: none; min-height: min(12rem, 25vh);">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th>Concepto</th>
                    <th>Cuenta clasificadora</th>
                    <th>Fuente</th>
                    <th>Porcentaje</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrLineas" :key="index">
                    <td>{{ linea.cuenta.code }}</td>
                    <td>{{ linea.cuenta.name }}</td>
                    <td>{{ nombreConcepto(linea.concepto) }}</td>
                    <td>{{ linea.clasificadora.code }}</td>
                    <td>{{ linea.fuente.code }}</td>
                    <td class="text-right">{{ linea.porcentaje }}%</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="eliminar(index)">Eliminar</button></td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td colspan="7" class="text-center">Agregue al menos un detalle.</td>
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
                                <tr v-for="item in arrModal" :key="item.code" class="cursor-pointer" :class="{ 'fw-bold': item.selectable === false }" @dblclick="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                        <p v-else-if="arrModal.length >= <?= \Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran los primeros resultados; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
