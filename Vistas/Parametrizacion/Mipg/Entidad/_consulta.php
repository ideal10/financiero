<?php
/**
 * Los datos de Entidad para quien no puede cambiarlos.
 */
use Modules\Mipg\Entidad\EntidadForm;

?>
            <div v-show="strParte === 'entidad'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <dl class="datos-rubro">
<?php foreach (EntidadForm::TEXTS as $nombre => [, $titulo]) { ?>
                        <div class="campo-ancho"><dt><?= $titulo ?></dt><dd>{{ objForm.<?= $nombre ?> || '—' }}</dd></div>
<?php } ?>
                        <div class="campo-ancho"><dt>Departamento</dt><dd>{{ nombreDe(arrDepartamentos, objForm.departamento) }}</dd></div>
                        <div class="campo-ancho"><dt>Municipio</dt><dd>{{ nombreDe(arrMunicipios, objForm.municipio) }}</dd></div>
                        <div class="campo-ancho"><dt>Representante legal</dt><dd>{{ objForm.terceros.representante.document }} {{ objForm.terceros.representante.name || '—' }}</dd></div>
<?php foreach (EntidadForm::CHOICES as $nombre => [, $titulo, $opciones]) { ?>
                        <div><dt><?= $titulo ?></dt><dd>{{ <?= htmlspecialchars((string) json_encode((object) $opciones, JSON_UNESCAPED_UNICODE), ENT_NOQUOTES, 'UTF-8') ?>[objForm.<?= $nombre ?>] || '—' }}</dd></div>
<?php } ?>
                    </dl>
                </section>
            </div>
            <div v-show="strParte === 'parafiscales'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <dl class="datos-rubro">
<?php foreach (array_diff_key(EntidadForm::THIRD_PARTIES, ['representante' => true]) as $nombre => [, , $titulo]) { ?>
                        <div class="campo-ancho"><dt><?= $titulo ?></dt><dd>{{ objForm.terceros.<?= $nombre ?>.document }} {{ objForm.terceros.<?= $nombre ?>.name || '—' }}</dd></div>
<?php } ?>
                        <div class="campo-ancho"><dt>Operador de planilla</dt><dd>{{ blnAmsResponde ? objForm.operador || '—' : 'No hay conexión con AMS' }}</dd></div>
                    </dl>
                </section>
            </div>
            <div v-show="strParte === 'correos'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <dl class="datos-rubro">
                        <div v-for="modulo in arrModulos" :key="modulo.id" class="campo-ancho"><dt>{{ modulo.name }}</dt><dd>{{ modulo.email || '—' }}</dd></div>
                    </dl>
                </section>
            </div>
