<?php
/**
 * El aviso de que al certificado del plan de adquisiciones no le alcanza el
 * valor de la solicitud, con lo que se recomienda hacer. Al guardar se pide
 * aceptarlo (aceptarMenorValor() de solicitud_cdp.js).
 */
?>
            <p v-if="strMenorValor" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strMenorValor }} Lo recomendado es <a href="<?= htmlspecialchars(URL, ENT_QUOTES, 'UTF-8') ?>/almacen/movimientos/solicitud-paa/crear" target="_blank" rel="noopener" class="fw-bold">modificar primero el plan</a> y pedir un certificado por el valor completo. Si continúa, al guardar debe aceptarlo y queda en la auditoría.</p>
