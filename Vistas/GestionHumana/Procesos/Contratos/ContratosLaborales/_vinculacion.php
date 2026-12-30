<?php
/** El tipo de vinculación, su ayuda y su norma, en Crear y Ver. */
?>
                <div class="d-flex w-100">
                    <div class="form-control w-50">
                        <label class="form-label" for="tipo_vinculacion">Tipo de vinculación <span class="text-danger fw-bolder">*</span>:</label>
                        <select id="tipo_vinculacion" v-model="selectTipoVinculacion">
                            <option v-for="tipo in arrVinculaciones" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                        </select>
                        <span class="celda-secundaria">{{ ayudaVinculacion }}</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 p-1 w-50">
                        <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :norma="norma"></norma-consulta>
                    </div>
                </div>
