<?php
/**
 * The fields of a line: the one line of a simple code, or the line being
 * added to a compound one. Account, classifier account and source only when
 * the code posts to the budget (not of third parties and it affects the
 * budget); source and section only on compound lines.
 */
?>
            <div class="form-control w-25">
                <label class="form-label">Concepto contable<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objLinea.concepto">
                    <option value="">Seleccione</option>
                    <option v-if="objLinea.concepto && !arrConceptos.some((e) => e.code === objLinea.concepto)" :value="objLinea.concepto">{{ objLinea.concepto }} - (no es un concepto de ingresos)</option>
                    <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                </select>
            </div>
            <div v-if="isPresupuestal" class="form-control w-25">
                <label class="form-label">Cuenta presupuestal<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="colordobleclik w-40" v-model="objLinea.cuenta.code" @dblclick="abrirModal('cuenta')" @change="buscarCodigo('cuenta')" title="Doble clic para buscar">
                    <input type="text" :value="objLinea.cuenta.name" :title="objLinea.cuenta.name" disabled>
                </div>
            </div>
            <div v-if="isPresupuestal && objLinea.clasificador" class="form-control w-15">
                <label class="form-label text-nowrap">{{ objClasificadores[objLinea.clasificador] }}<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik" v-model="objLinea.clasificadora.code" @dblclick="abrirModal('clasificadora')" @change="buscarCodigo('clasificadora')" :title="objLinea.clasificadora.name || 'Doble clic para buscar'">
            </div>
            <div v-if="isPresupuestal && objCabecera.tipo === 'C'" class="form-control w-10">
                <label class="form-label">Fuente:</label>
                <input type="text" class="colordobleclik" v-model="objLinea.fuente.code" @dblclick="abrirModal('fuente')" @change="buscarCodigo('fuente')" :title="objLinea.fuente.name || 'Doble clic para buscar'">
            </div>
            <div v-if="objCabecera.tipo === 'C'" class="form-control w-15">
                <label class="form-label">Sección presupuestal:</label>
                <select v-model="objLinea.seccion">
                    <option value="">Ninguna</option>
                    <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                </select>
            </div>
            <div class="form-control w-10">
                <label class="form-label">Porcentaje<span class="text-danger fw-bolder">*</span>:</label>
                <input type="number" class="text-right" v-model="objLinea.porcentaje" min="0" max="100" step="any">
            </div>
