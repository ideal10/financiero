<?php
/**
 * Lo que está mal en lo guardado (CodigoNotaParametrizacion). Va en Ver y Editar.
 */
?>
        <p v-if="objAdvertencias.errores.length" class="nota-ayuda nota-ayuda--alerta"><strong>Por corregir:</strong> {{ objAdvertencias.errores.join(' ') }}</p>
        <p v-if="objAdvertencias.avisos.length" class="nota-ayuda nota-ayuda--alerta"><strong>Revise:</strong> {{ objAdvertencias.avisos.join(' ') }}</p>
