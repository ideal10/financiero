<?php
/**
 * El aviso de que la fecha es anterior a la del último recibo, con la casilla
 * para aceptarlo (Crear y Ver). Usa objAviso ({number, date} o null) e
 * isAvisoAceptado de la pantalla.
 *
 * @var string $reciboAviso  con cuál se compara: 'último recibo' o 'recibo anterior'
 */
?>
                    <div v-if="objAviso" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">
                        <p class="m-0">Va a guardar una fecha ({{ fechaCorta(strFecha) }}) anterior a la del <?= $reciboAviso ?>, el {{ objAviso.number }} del {{ fechaCorta(objAviso.date) }}.</p>
                        <label class="contrato-marca" for="aceptaAviso"><span class="form-switch"><input type="checkbox" id="aceptaAviso" v-model="isAvisoAceptado"><span></span></span>He leído el aviso y acepto guardar con esta fecha. La respuesta queda en la auditoría.</label>
                    </div>
