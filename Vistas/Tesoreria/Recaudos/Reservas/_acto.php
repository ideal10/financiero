<?php
/**
 * El acto administrativo de la reserva (objActo), de solo lectura. En Crear el
 * nombre ya sale en el campo donde se escoge.
 *
 * @var array<string, mixed> $data  tipo_pagina
 */
?>
                    <div v-if="objActo" class="datos-rubro--fondo">
                        <dl class="datos-rubro">
                            <div><dt>Acto administrativo</dt><dd><a :href="urlActo" target="_blank" rel="noopener" title="Abrir el acto en otra pestaña"><?= $data['tipo_pagina'] === 1 ? 'Ver el acto' : '{{ objActo.label || objActo.id }}' ?></a></dd></div>
                            <div><dt>Fecha del acto</dt><dd>{{ fechaCorta(objActo.date) || '—' }}</dd></div>
                            <div><dt>Vigencia</dt><dd>{{ objActo.fiscal_year }}</dd></div>
                        </dl>
<?php if ($data['tipo_pagina'] !== 1) { ?>
                        <dl class="datos-rubro mt-2">
                            <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objActo.name || '—' }}</dd></div>
                        </dl>
<?php } ?>
                    </div>
