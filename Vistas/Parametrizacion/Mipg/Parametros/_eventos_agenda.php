                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Tipo de evento</h2></header>
                    <p class="nota-ayuda">La agenda ofrece los tipos activos al crear un evento. Los eventos guardados con un tipo inactivo lo conservan.</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="evento-nombre">Nombre<span class="text-danger">*</span></label>
                            <input id="evento-nombre" type="text" v-model="objForm.nombre" maxlength="100">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Estado</span>
                            <div class="segmentado" role="radiogroup" aria-label="Estado">
                                <button type="button" role="radio" :aria-checked="objForm.activo === 1" :class="{ 'segmentado--activo': objForm.activo === 1 }" @click="objForm.activo = 1">Activo</button>
                                <button type="button" role="radio" :aria-checked="objForm.activo === 0" :class="{ 'segmentado--activo': objForm.activo === 0 }" @click="objForm.activo = 0">Inactivo</button>
                            </div>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="evento-descripcion">Descripción</label>
                            <input id="evento-descripcion" type="text" v-model="objForm.descripcion" maxlength="200">
                        </div>
                    </div>
                </section>
