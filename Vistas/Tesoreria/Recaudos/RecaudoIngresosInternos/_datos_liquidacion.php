<?php
/**
 * Los datos de la liquidación (objLiquidacion): una fila de tres datos cortos
 * y el tercero debajo, a todo el ancho.
 *
 * @var array<string, mixed> $data  reflejar: allí no se enlaza a Tesorería
 */
?>
                        <dl class="datos-rubro">
                            <div><dt>Liquidación</dt><dd><?php if ($data['reflejar']) { ?>{{ objLiquidacion.number }}<?php } else { ?><a :href="urlLiquidacion" target="_blank" rel="noopener" title="Abrir la liquidación en otra pestaña">{{ objLiquidacion.number }}</a><?php } ?></dd></div>
                            <div><dt>Fecha de la liquidación</dt><dd>{{ fechaCorta(objLiquidacion.date) }}</dd></div>
                            <div><dt>Medio de pago</dt><dd>{{ objLiquidacion.payment }}</dd></div>
                        </dl>
                        <dl class="datos-rubro mt-2">
                            <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objLiquidacion.third_party, objLiquidacion.third_party_name) }}</dd></div>
                        </dl>
