<?php
/** El empleado que hace la solicitud y la firma; abre la ventana de _empleados.php. */
?>
                <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objEmpleado }" role="button" tabindex="0" @click="abrirEmpleados()" @keyup.enter="abrirEmpleados()">
                    <span class="selector-catalogo__etiqueta">Quién solicita<span class="text-danger">*</span></span>
                    <span v-if="objEmpleado" class="selector-catalogo__valor"><strong>{{ objEmpleado.name }}</strong>{{ objEmpleado.position_name }} · {{ objEmpleado.document }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar al empleado que hace y firma la solicitud</span>
                </div>
