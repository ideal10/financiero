<?php
/** En Crear y Ver: primero el tipo de vinculación y, según él, el tipo de contrato y su terminación. */
?>
                <div class="d-flex flex-wrap align-items-center gap-2 p-1">
                    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :norma="norma"></norma-consulta>
                </div>
                <div class="d-flex w-100">
                    <div class="d-flex" :class="muestraTerminacion ? 'w-50' : 'w-100'">
                        <div class="form-control">
                            <label class="form-label" for="tipo_vinculacion">Tipo de vinculación <span class="text-danger fw-bolder">*</span>:</label>
                            <select id="tipo_vinculacion" v-model="selectTipoVinculacion">
                                <option v-for="tipo in arrVinculaciones" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                            </select>
                            <span class="celda-secundaria">{{ ayudaVinculacion }}</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="tipo_contrato">Tipo de contrato <span v-if="escogeContrato" class="text-danger fw-bolder">*</span>:</label>
                            <select id="tipo_contrato" v-model.number="selectContrato" :disabled="!escogeContrato">
                                <option value="">{{ selectTipoVinculacion ? 'Seleccione' : 'Escoja primero la vinculación' }}</option>
                                <option v-for="tipo in arrTiposContrato" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                            </select>
                            <span class="celda-secundaria">{{ ayudaContrato }}</span>
                        </div>
                    </div>
                    <div class="w-50 d-flex" v-if="muestraTerminacion">
                        <div class="form-control">
                            <label class="form-label" for="fecha_terminacion">Fecha de terminación <span v-if="exigeTerminacion" class="text-danger fw-bolder">*</span>:</label>
                            <input type="date" id="fecha_terminacion" v-model="txtFechaTerminacion" :min="txtFechaIngreso" :disabled="contratoFijado">
                            <span class="celda-secundaria">{{ exigeTerminacion ? '' : 'Opcional: si el periodo o el nombramiento tiene fecha final.' }}</span>
                        </div>
                        <div class="form-control" v-if="selectContrato === 2">
                            <label class="form-label">Renovación automática:</label>
                            <label for="labelCheckName" class="form-switch">
                                <input type="checkbox" id="labelCheckName" v-model="isAutomatico">
                                <span></span>
                            </label>
                        </div>
                    </div>
                </div>
