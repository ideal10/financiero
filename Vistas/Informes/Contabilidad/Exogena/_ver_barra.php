<?php
/**
 * La primera línea de Ver: qué se puede hacer, activar o desactivar y si hay
 * cambios sin guardar.
 */
?>
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ isEditable ? 'Cambie lo que necesite y guarde. Uno inactivo no se ofrece en configuraciones nuevas; las guardadas no cambian.' : 'Solo consulta: no tiene permiso para actualizar.' }}</p>
            <span v-if="isEditable" class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-white text-nowrap" :disabled="isLoading" @click="cambiarEstado(objRegistro)">{{ objRegistro.active ? 'Desactivar' : 'Activar' }}</button>
                <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
            </span>
        </div>
