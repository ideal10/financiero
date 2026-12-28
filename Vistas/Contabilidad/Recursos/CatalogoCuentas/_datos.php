<?php /** Lo que se escribe de la cuenta, en Crear y en Ver (catalogo_cuentas.js). */ ?>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="descripcion">Descripción<span class="text-danger">*</span></label>
                                <input type="text" id="descripcion" v-model="txtDescripcion" maxlength="400" autocomplete="off">
                            </div>
                            <div class="form-control">
                                <span class="form-label">Naturaleza<span class="text-danger">*</span></span>
                                <div class="segmentado" role="group" aria-label="Naturaleza">
                                    <button v-for="(nombre, naturaleza) in NATURALEZAS" :key="naturaleza" type="button" :class="{ 'segmentado--activo': selectNaturaleza === naturaleza }" :aria-pressed="String(selectNaturaleza === naturaleza)" @click="selectNaturaleza = naturaleza">{{ nombre }}</button>
                                </div>
                            </div>
                        </div>
