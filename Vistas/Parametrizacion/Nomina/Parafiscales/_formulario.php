<?php
/**
 * El formulario de Crear y de Ver: el porcentaje y, por sector, los conceptos
 * contables. Quien no puede editar lo ve sin campos. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/parafiscales.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
$conceptos = [
    'funcionamiento' => ['Funcionamiento', true], 'temp_funcionamiento' => ['Temporal funcionamiento', true], 'inversion' => ['Inversión', true],
    'temp_inversion' => ['Inversión temporal', true], 'comercio' => ['Gastos de comercialización', false], 'temp_comercio' => ['Temporal gastos de comercialización', false],
];
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>El aporte</h2>
                    <span class="d-flex gap-1">
                        <norma-consulta v-for="(norma, clave) in objOpciones.normas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
                    </span>
                </header>
<?php if ($editable) { ?>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="200" autocomplete="off" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
                    <div class="form-control">
                        <span class="form-label" id="etiquetaTipo">Tipo<span class="text-danger">*</span></span>
                        <div class="segmentado" role="group" aria-labelledby="etiquetaTipo">
                            <button type="button" :class="{ 'segmentado--activo': objForm.tipo === 'A' }" :aria-pressed="objForm.tipo === 'A'" title="Lo paga la entidad" @click="objForm.tipo = 'A'">Aporte</button>
                            <button type="button" :class="{ 'segmentado--activo': objForm.tipo === 'D' }" :aria-pressed="objForm.tipo === 'D'" title="Se le descuenta al empleado" @click="objForm.tipo = 'D'">Descuento</button>
                        </div>
                        <?= $errorDe('tipo') ?>

                    </div>
                    <div class="form-control">
                        <label class="form-label" for="porcentaje">Porcentaje<span class="text-danger">*</span></label>
                        <input type="text" id="porcentaje" class="text-right" inputmode="decimal" maxlength="8" autocomplete="off" placeholder="Ej. 0.522" :value="objForm.porcentaje" @input="escribirPorcentaje($event)">
                        <?= $errorDe('porcentaje') ?>

                    </div>
                </div>
<?php } else { ?>
                <dl class="datos-rubro">
                    <div><dt>Tipo</dt><dd>{{ objForm.tipo === 'A' ? 'Aporte' : 'Descuento' }}</dd></div>
                    <div><dt>Porcentaje</dt><dd>{{ objForm.porcentaje }} %</dd></div>
                </dl>
<?php } ?>
            </section>

            <section v-for="(linea, indice) in objForm.lineas" :key="indice" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Conceptos contables<span v-if="linea.sector !== 'N/A'"> · Sector {{ (objOpciones.sectores?.[linea.sector] || '').toLowerCase() }}</span></h2>
<?php if ($editable) { ?>
                    <button v-if="objForm.lineas.length > 1" type="button" class="btn btn-sm btn-danger" @click="quitarLinea(indice)">Quitar</button>
<?php } ?>
                </header>
<?php if ($editable) { ?>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" :for="'sector' + indice">Sector<span class="text-danger">*</span></label>
                        <select :id="'sector' + indice" v-model="linea.sector" @change="limpiarError('lineas')">
                            <option v-for="(nombre, clave) in objOpciones.sectores" :key="clave" :value="clave" :disabled="clave !== linea.sector && isSectorUsado(clave)">{{ nombre }}</option>
                        </select>
                    </div>
<?php foreach ($conceptos as $campo => [$nombre, $requerido]) { ?>
                    <div class="form-control">
                        <label class="form-label" :for="'<?= $campo ?>' + indice"><?= $nombre ?><?= $requerido ? '<span class="text-danger">*</span>' : '' ?></label>
                        <select :id="'<?= $campo ?>' + indice" v-model="linea.<?= $campo ?>" @change="limpiarError('lineas')">
                            <option value=""><?= $requerido ? 'Seleccione' : 'Ninguno' ?></option>
                            <option v-for="concepto in conElGuardado(objOpciones.conceptos?.<?= $campo ?>, linea.<?= $campo ?>)" :key="concepto.codigo" :value="concepto.codigo">{{ concepto.codigo }} - {{ concepto.nombre }}</option>
                        </select>
                    </div>
<?php } ?>
                </div>
<?php } else { ?>
                <dl class="datos-rubro">
<?php foreach ($conceptos as $campo => [$nombre]) { ?>
                    <div class="datos-rubro__completo"><dt><?= $nombre ?></dt><dd>{{ nombreConcepto('<?= $campo ?>', linea.<?= $campo ?>) }}</dd></div>
<?php } ?>
                </dl>
<?php } ?>
            </section>
<?php if ($editable) { ?>
            <?= $errorDe('lineas') ?>

            <div class="d-flex gap-2">
                <button v-if="strSectorLibre !== ''" type="button" class="btn btn-white" title="Otra fila de conceptos, para otro sector" @click="agregarLinea()">Agregar otro sector</button>
                <button type="button" class="btn btn-primary" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
            </div>
<?php } ?>
