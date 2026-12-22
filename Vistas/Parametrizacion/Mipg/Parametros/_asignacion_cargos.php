                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Funcionario y cargo</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.documento }"
                            role="button" tabindex="0" @click="abrirFuncionarios()" @keyup.enter="abrirFuncionarios()">
                            <span class="selector-catalogo__etiqueta">Funcionario<span class="text-danger">*</span></span>
                            <span v-if="objForm.documento" class="selector-catalogo__valor"><strong>{{ objForm.documento }}</strong>{{ objForm.funcionario || 'No existe en terceros' }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar por documento o nombre</span>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="asignacion-cargo">Cargo<span class="text-danger">*</span></label>
                            <select id="asignacion-cargo" v-model="objForm.cargo">
                                <option value="0" disabled>Seleccione</option>
                                <option v-for="cargo in objOpciones.cargos" :key="cargo.code" :value="String(cargo.code)">{{ cargo.code }} - {{ cargo.name }}</option>
                            </select>
                        </div>
                    </div>
                </section>

                <div v-show="blnModal" class="modal" @click.self="blnModal = false">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Buscar funcionario</h5>
                                <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                            </div>
                            <div class="modal-body">
                                <div class="formulario-fila">
                                    <div class="form-control campo-xl">
                                        <label class="form-label" for="asignacion-buscar">Buscar</label>
                                        <input id="asignacion-buscar" ref="buscarModal" type="search" v-model="strFuncionario" placeholder="Documento o nombre" @keydown.esc="blnModal = false">
                                    </div>
                                </div>
                                <div class="resumen-busqueda"><span>Clic en una fila para escogerla</span><span>{{ funcionariosFiltrados.length }} funcionarios</span></div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                                    <table class="table table-hover fw-normal">
                                        <tbody>
                                            <tr v-for="funcionario in funcionariosFiltrados" :key="funcionario.document" class="cursor-pointer" :class="{ 'fila-seleccionada': funcionario.document === objForm.documento }" @click="elegirFuncionario(funcionario)">
                                                <td class="fw-bold text-nowrap" style="width: 1%;">{{ funcionario.document }}</td>
                                                <td>{{ funcionario.name }}</td>
                                            </tr>
                                            <tr v-if="!funcionariosFiltrados.length"><td colspan="2" class="text-center">Ningún funcionario activo coincide.</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
