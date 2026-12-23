<?php
/**
 * El formulario de Crear y de Ver, con los mismos paneles del acto de
 * Presupuesto (Vistas/Presupuesto/Procesos/ActoAdministrativo/_formulario.php):
 * los datos a la izquierda; los valores y el documento a la derecha. Si no se
 * puede editar, los campos salen deshabilitados. Datos y métodos:
 * assets/js/Planeacion/Procesos/acto_administrativo.js.
 *
 * @var array<string, mixed> $data  editable, tipos, extensiones y largo; en Ver, además registra
 */
$bloqueado = $data['editable'] ? '' : ' disabled';
$erroresDe = static fn (string $campo): string => '<ul v-if="errores.'.$campo.'" class="lista-errores"><li v-for="mensaje in errores.'.$campo.'" :key="mensaje">{{ mensaje }}</li></ul>'."\n";
?>
                <div class="opciones-tarjeta">
                    <div class="opciones-tarjeta__opcion opciones-tarjeta__opcion--activa">
                        <strong>Modificación</strong>
                        <span>Adiciones, reducciones y traslados a los proyectos</span>
                    </div>
                </div>

                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del acto</h2></header>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control">
                                <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                                <input type="date" id="fecha" class="text-center" v-model="objActo.date"<?= $bloqueado ?>>
                                <?= $erroresDe('date') ?>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="numeroActo">Número<span class="text-danger">*</span></label>
                                <input type="text" id="numeroActo" class="text-center" inputmode="numeric" maxlength="5" placeholder="Ej. 12" v-model.trim="objActo.number"<?= $bloqueado ?>>
                                <?= $erroresDe('number') ?>
                            </div>
                            <div class="form-control">
                                <span class="form-label">Tipo de acto<span class="text-danger">*</span></span>
                                <div class="segmentado" role="radiogroup" aria-label="Tipo de acto">
<?php foreach ($data['tipos'] as $codigo => $nombre) { ?>
                                    <button type="button" role="radio" title="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>" :class="{ 'segmentado--activo': objActo.act_type === '<?= (int) $codigo ?>' }" :aria-checked="objActo.act_type === '<?= (int) $codigo ?>'" @click="objActo.act_type = '<?= (int) $codigo ?>'"<?= $bloqueado ?>><?= htmlspecialchars(str_replace('Por ', '', $nombre), ENT_QUOTES, 'UTF-8') ?></button>
<?php } ?>
                                </div>
                                <?= $erroresDe('act_type') ?>
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label d-flex" for="descripcion">Descripción<span class="text-danger">*</span>
                                    <span class="formulario-contador" :class="{ 'formulario-contador--excedido': objActo.description.length > <?= (int) $data['largo'] ?> }">{{ objActo.description.length }} / <?= (int) $data['largo'] ?></span>
                                </label>
                                <textarea id="descripcion" class="formulario-textarea" rows="5" placeholder="Descripción u objeto del acto" v-model="objActo.description"<?= $bloqueado ?>></textarea>
                                <?= $erroresDe('description') ?>
                            </div>
                        </div>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Valores</h2>
                            <span class="panel-formulario__etiqueta">Modificación</span>
                        </header>
                        <div class="valores-acto">
<?php foreach (['addition' => 'Adición', 'reduction' => 'Reducción', 'transfer' => 'Traslado'] as $campo => $nombre) { ?>
                            <label class="valores-acto__fila">
                                <span><?= $nombre ?></span>
                                <span class="valores-acto__campo"><span>$</span><input type="text" inputmode="decimal" placeholder="0.00" :value="objActo.<?= $campo ?>" @input="escribirValor('<?= $campo ?>', $event)" @blur="formatearValor('<?= $campo ?>')" @focus="$event.target.select()"<?= $bloqueado ?>></span>
                            </label>
                            <?= $erroresDe($campo) ?>
<?php } ?>
                            <div class="valores-acto__total">
                                <span>Total del acto</span>
                                <strong>{{ dinero(total) }}</strong>
                            </div>
                        </div>

<?php if ($data['registra'] ?? false) { ?>
                        <header v-if="strEstado !== 'N' && modificaciones.length" class="panel-formulario__encabezado">
                            <h2>Rubros</h2>
                            <a v-for="modificacion in modificaciones" :key="modificacion.url" :href="modificacion.url" class="panel-formulario__etiqueta">{{ modificacion.nombre }}</a>
                        </header>
<?php } ?>
                        <header class="panel-formulario__encabezado">
                            <h2>Documento</h2>
                            <a v-if="objGuardado?.fileUrl" :href="objGuardado.fileUrl" target="_blank" rel="noopener" class="panel-formulario__etiqueta">Ver el documento actual</a>
                            <span v-else-if="objGuardado" class="panel-formulario__etiqueta">Sin documento</span>
                        </header>
                        <label class="archivo-adjunto<?= $data['editable'] ? '' : ' archivo-adjunto--bloqueado' ?>" :class="{ 'archivo-adjunto--elegido': objArchivo }">
                            <input type="file" ref="archivo" accept=".<?= implode(',.', $data['extensiones']) ?>" @change="elegirArchivo($event)"<?= $bloqueado ?>>
                            <template v-if="objArchivo">
                                <strong class="archivo-adjunto__nombre" :title="objArchivo.name">{{ objArchivo.name }}</strong>
                                <span>{{ tamanoArchivo }} · clic para cambiarlo</span>
                            </template>
                            <template v-else>
                                <strong>{{ objGuardado?.file ? 'Reemplazar el documento' : 'Adjuntar el documento' }}</strong>
                                <span>Opcional · <?= strtoupper(implode(', ', $data['extensiones'])) ?></span>
                            </template>
                        </label>
                        <button v-if="objArchivo" type="button" class="btn btn-danger btn-sm archivo-adjunto__quitar" @click="quitarArchivo()">Quitar el documento elegido</button>
                        <?= $erroresDe('file') ?>
                    </section>
                </div>
