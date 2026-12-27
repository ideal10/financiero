<?php
/**
 * El aviso de que un contrato tiene rubros de inversión que no salen de un
 * certificado de proyecto, con el proceso que se recomienda. Al guardar se pide
 * aceptarlo (porAceptar() de solicitud_cdp.js).
 */
?>
            <p v-if="strSinCertificado" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strSinCertificado }} Lo recomendado es <a href="<?= htmlspecialchars(URL, ENT_QUOTES, 'UTF-8') ?>/planeacion/procesos/solicitud-proyecto/crear" target="_blank" rel="noopener" class="fw-bold">solicitar primero el certificado</a> a Planeación y, cuando lo expida, agregarlo en el paso Soporte. Si continúa sin él, al guardar debe aceptarlo y queda en la auditoría.</p>
