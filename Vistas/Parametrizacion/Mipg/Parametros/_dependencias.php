                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Dependencia</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="dependencia-nombre">Nombre<span class="text-danger">*</span></label>
                            <input id="dependencia-nombre" type="text" v-model="objForm.nombre" maxlength="100">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="dependencia-pertenece">Pertenece a</label>
                            <select id="dependencia-pertenece" v-model="objForm.pertenece">
                                <option value="0">0 - NINGUNO</option>
                                <option v-if="padreInactivo" :value="String(objRegistro.parent)">{{ objRegistro.parent_name }} (inactiva)</option>
                                <option v-for="dependencia in objOpciones.dependencias" :key="dependencia.code" :value="String(dependencia.code)">{{ dependencia.code }} - {{ dependencia.name }}</option>
                            </select>
                        </div>
                    </div>
                </section>
