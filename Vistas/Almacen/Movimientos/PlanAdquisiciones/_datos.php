<?php
/**
 * Los datos de un PAA, por grupos: qué es, cuánto vale, cuándo, cómo se
 * contrata y quién responde. En $paa, el objeto de Vue que los tiene.
 */
?>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="campo-ancho"><dt>Descripción</dt><dd>{{ <?= $paa ?>.description }}</dd></div>
                    </dl>
                    <div class="resumen-modificacion">
                        <div class="resumen-modificacion__cifra resumen-modificacion__cifra--completa">
                            <span>Valor total estimado</span>
                            <strong :title="$formatNumber(<?= $paa ?>.total)">{{ $formatNumber(<?= $paa ?>.total) }}</strong>
                        </div>
                        <div class="resumen-modificacion__cifra">
                            <span>Valor en la vigencia</span>
                            <strong :title="$formatNumber(<?= $paa ?>.current_year)">{{ $formatNumber(<?= $paa ?>.current_year) }}</strong>
                        </div>
                        <div class="resumen-modificacion__cifra">
                            <span>Vigencias futuras</span>
                            <strong :title="<?= $paa ?>.future_status">{{ <?= $paa ?>.future_years === 'Si' ? 'Sí · ' + <?= $paa ?>.future_status : 'No requiere' }}</strong>
                        </div>
                    </div>
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Programación</p>
                    <dl class="datos-rubro">
                        <div><dt>Fecha de creación</dt><dd>{{ dmy(<?= $paa ?>.registered_on) }}</dd></div>
                        <div><dt>Inicio estimado</dt><dd>{{ dmy(<?= $paa ?>.start_date) }}</dd></div>
                        <div><dt>Duración estimada</dt><dd>{{ <?= $paa ?>.duration }}</dd></div>
                    </dl>
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Contratación</p>
                    <dl class="datos-rubro">
                        <div><dt>Modalidad de selección</dt><dd class="text-wrap">{{ <?= $paa ?>.method_name }}</dd></div>
                        <div><dt>Fuente de los recursos</dt><dd class="text-wrap">{{ <?= $paa ?>.source_name }}</dd></div>
                    </dl>
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Responsable</p>
                    <dl class="datos-rubro">
                        <div><dt>Nombre</dt><dd class="text-wrap">{{ <?= $paa ?>.responsible_name || '—' }}</dd></div>
                        <div><dt>Cargo</dt><dd class="text-wrap">{{ <?= $paa ?>.responsible_position || '—' }}</dd></div>
                    </dl>
