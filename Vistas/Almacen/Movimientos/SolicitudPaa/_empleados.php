<?php
/** La ventana para elegir el empleado que solicita: los que tienen un cargo activo en la entidad. */
?>
    <div v-show="blnModalEmpleados" class="modal" @click.self="blnModalEmpleados = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Elegir quién solicita</h5>
                    <button type="button" @click="blnModalEmpleados = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="solicitud-empleado-buscar">Buscar</label>
                            <input id="solicitud-empleado-buscar" ref="buscarEmpleado" type="search" v-model="strBuscarEmpleado" placeholder="Nombre, documento o cargo" @keydown.esc="blnModalEmpleados = false">
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Clic en una fila para elegirla. Salen los empleados con un cargo activo en la entidad.</span></div>
                    <div class="overflow-auto max-vh-50">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th>Documento</th><th>Nombre</th><th>Cargo</th></tr></thead>
                            <tbody>
                                <tr v-for="empleado in empleadosFiltrados" :key="empleado.document + '-' + empleado.position" class="cursor-pointer" :class="{ 'fila-seleccionada': esEmpleado(empleado) }" @click="elegirEmpleado(empleado)">
                                    <td class="text-center text-nowrap" style="width: 1%;">{{ empleado.document }}</td>
                                    <td>{{ empleado.name }}</td>
                                    <td>{{ empleado.position_name }}</td>
                                </tr>
                                <tr v-if="!empleadosFiltrados.length"><td colspan="3" class="text-center">Ningún empleado coincide.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
