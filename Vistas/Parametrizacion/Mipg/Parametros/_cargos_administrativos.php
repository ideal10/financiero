                <div class="paneles-formulario" :class="{ 'paneles-formulario--uno': !objOpciones.requisitos.length }">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Cargo</h2></header>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="cargo-nombre">Nombre del cargo<span class="text-danger">*</span></label>
                                <input id="cargo-nombre" type="text" v-model="objForm.nombre" maxlength="100">
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="cargo-jefe">Jefe directo</label>
                                <select id="cargo-jefe" v-model="objForm.jefe">
                                    <option value="0">NINGUNO</option>
                                    <option v-for="cargo in objOpciones.cargos" :key="cargo.code" :value="String(cargo.code)">{{ cargo.code }} - {{ cargo.name }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="cargo-dependencia">Dependencia<span class="text-danger">*</span></label>
                                <select id="cargo-dependencia" v-model="objForm.dependencia">
                                    <option value="0" disabled>Seleccione</option>
                                    <option v-for="dependencia in objOpciones.dependencias" :key="dependencia.code" :value="String(dependencia.code)">{{ dependencia.code }} - {{ dependencia.name }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="cargo-nivel">Nivel salarial<span class="text-danger">*</span></label>
                                <select id="cargo-nivel" v-model="objForm.nivel">
                                    <option value="0" disabled>Seleccione</option>
                                    <option v-for="nivel in objOpciones.niveles" :key="nivel.code" :value="String(nivel.code)">{{ nivel.code }} - {{ nivel.name }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="cargo-tipo">Tipo de cargo</label>
                                <select id="cargo-tipo" v-model="objForm.tipo">
                                    <option v-for="tipo in objOpciones.tipos" :key="tipo.code" :value="tipo.code">{{ tipo.name }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="cargo-grado">Grado</label>
                                <select id="cargo-grado" v-model="objForm.grado">
                                    <option v-for="grado in objOpciones.grados" :key="grado.code" :value="grado.code">{{ grado.name }}</option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section v-if="objOpciones.requisitos.length" class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Requisitos del cargo</h2>
                            <span class="panel-formulario__contador" title="Requisitos marcados">{{ objForm.requisitos.length }}</span>
                        </header>
                        <template v-for="(seccion, i) in objOpciones.requisitos" :key="i">
                            <template v-for="(tipo, j) in seccion.types" :key="j">
                                <h3 class="panel-formulario__paso panel-formulario__paso--simple">{{ seccion.name }} · {{ tipo.name }}</h3>
                                <label v-for="requisito in tipo.requirements" :key="requisito.id" class="form-checkbox m-0 cursor-pointer">
                                    <input type="checkbox" class="me-2" :value="requisito.id" v-model="objForm.requisitos">
                                    {{ requisito.name }}
                                </label>
                            </template>
                        </template>
                    </section>
                </div>
