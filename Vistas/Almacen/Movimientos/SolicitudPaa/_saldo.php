<?php
/** El valor en la vigencia del PAA y cuánto queda por certificar. */
?>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra"><span>Valor en la vigencia</span><strong>{{ $formatNumber(objSaldo.current_year) }}</strong></div>
                            <div class="resumen-modificacion__cifra"><span>Certificado</span><strong>{{ $formatNumber(objSaldo.certified) }}</strong></div>
                            <div class="resumen-modificacion__cifra"><span>En otras solicitudes</span><strong>{{ $formatNumber(objSaldo.pending) }}</strong></div>
                            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': excedeSaldo }"><span>Disponible</span><strong>{{ $formatNumber(objSaldo.available) }}</strong></div>
                        </div>
