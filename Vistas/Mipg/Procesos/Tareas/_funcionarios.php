<?php
/**
 * La ventana para escoger un funcionario, en la bandeja y en Nueva tarea.
 * Datos y métodos: assets/js/Mipg/Procesos/tareas.js.
 */
?>
    <div v-show="blnModal" class="modal" @click.self="blnModal = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar funcionario</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="tareas-funcionario">Buscar</label>
                            <input id="tareas-funcionario" ref="buscarModal" type="search" v-model="strBuscar" placeholder="Nombre, documento o cargo" @keydown.esc="blnModal = false">
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Clic en una fila para escogerla</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody>
                                <tr v-for="funcionario in funcionariosFiltrados" :key="funcionario.document + '|' + funcionario.position" class="cursor-pointer" @click="agregarFuncionario(funcionario)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ funcionario.document }}</td>
                                    <td>{{ funcionario.name }}<div class="celda-secundaria">{{ funcionario.position_name }}</div></td>
                                    <td class="text-center" style="width: 1%;"><span v-if="!funcionario.user_active" class="badge badge-danger text-nowrap">Sin usuario activo</span></td>
                                </tr>
                                <tr v-if="!funcionariosFiltrados.length"><td colspan="3" class="text-center">Ningún funcionario disponible coincide.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
