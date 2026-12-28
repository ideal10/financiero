<?php
/**
 * Lo que está mal en lo guardado, en Ver y Editar de Medios de Pago y Cuentas
 * Bancarias (CatalogoTesoreriaController::warnings()).
 */
?>
        <p v-if="objAdvertencias.errores.length" class="nota-ayuda nota-ayuda--alerta"><strong>Por corregir:</strong> {{ objAdvertencias.errores.join(' ') }}</p>
        <p v-if="objAdvertencias.avisos.length" class="nota-ayuda nota-ayuda--alerta"><strong>Revise:</strong> {{ objAdvertencias.avisos.join(' ') }}</p>
