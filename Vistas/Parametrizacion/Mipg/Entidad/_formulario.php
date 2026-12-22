<?php
/**
 * Los campos de Entidad, que salen de las listas de EntidadForm.
 */
use Modules\Mipg\Entidad\EntidadForm;

$texto = function (string $nombre, string $clase = '') use ($obligatorio): void {
    [, $titulo, $largo, $esObligatorio] = EntidadForm::TEXTS[$nombre]; ?>
                        <div class="form-control <?= $clase ?>">
                            <label class="form-label" for="entidad-<?= $nombre ?>"><?= $titulo.($esObligatorio ? $obligatorio : '') ?></label>
                            <input id="entidad-<?= $nombre ?>" type="text" v-model="objForm.<?= $nombre ?>" maxlength="<?= $largo ?>">
                        </div>
<?php };
$lista = function (string $nombre): void {
    [, $titulo, $opciones] = EntidadForm::CHOICES[$nombre]; ?>
                        <div class="form-control">
                            <label class="form-label" for="entidad-<?= $nombre ?>"><?= $titulo ?></label>
                            <select id="entidad-<?= $nombre ?>" v-model="objForm.<?= $nombre ?>">
<?php foreach ($opciones as $valor => $opcion) { ?>
                                <option value="<?= $valor ?>"><?= $opcion ?></option>
<?php } ?>
                            </select>
                        </div>
<?php };
$tercero = function (string $nombre): void {
    [, , $titulo] = EntidadForm::THIRD_PARTIES[$nombre]; ?>
                        <div class="d-flex align-items-center campo-ancho">
                            <div class="selector-catalogo selector-catalogo--ancho w-100" :class="{ 'selector-catalogo--elegido': objForm.terceros.<?= $nombre ?>.name }"
                                role="button" tabindex="0" @click="abrirTerceros('<?= $nombre ?>')" @keyup.enter="abrirTerceros('<?= $nombre ?>')">
                                <span class="selector-catalogo__etiqueta"><?= $titulo ?></span>
                                <span v-if="objForm.terceros.<?= $nombre ?>.document || objForm.terceros.<?= $nombre ?>.name" class="selector-catalogo__valor"><strong>{{ objForm.terceros.<?= $nombre ?>.document || 'Sin documento' }}</strong>{{ objForm.terceros.<?= $nombre ?>.name }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar un tercero</span>
                            </div>
                            <button v-if="objForm.terceros.<?= $nombre ?>.document" type="button" class="btn btn-sm btn-danger ms-2" title="Quitar" aria-label="Quitar <?= $titulo ?>" @click="objForm.terceros.<?= $nombre ?> = { document: '', name: '' }">&times;</button>
                        </div>
<?php };
?>
            <div v-show="strParte === 'entidad'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Identificación</h2></header>
                    <div class="panel-formulario__rejilla">
<?php
$texto('razon_social', 'campo-doble');
$texto('nit');
$texto('sigla');
$lista('tipo_entidad');
$lista('orden');
$tercero('representante');
?>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Ubicación y contacto</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="entidad-departamento">Departamento<?= $obligatorio ?></label>
                            <select id="entidad-departamento" v-model="objForm.departamento" @change="cambiarDepartamento()">
                                <option value="" disabled>Seleccione</option>
                                <option v-for="departamento in arrDepartamentos" :key="departamento.code" :value="departamento.code">{{ departamento.name }} ({{ departamento.code }})</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="entidad-municipio">Municipio<?= $obligatorio ?></label>
                            <select id="entidad-municipio" v-model="objForm.municipio">
                                <option value="" disabled>Seleccione</option>
                                <option v-for="municipio in arrMunicipios" :key="municipio.code" :value="municipio.code">{{ municipio.name }} ({{ municipio.code }})</option>
                            </select>
                        </div>
<?php
$texto('telefono');
$texto('direccion', 'campo-ancho');
$texto('email');
$texto('web', 'campo-doble');
?>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Códigos y funcionamiento</h2></header>
                    <div class="panel-formulario__rejilla">
<?php
$texto('igac');
$texto('cgr');
array_map($lista, ['version', 'liquidacion', 'area', 'redondeo', 'restriccion']);
?>
                    </div>
                </section>
            </div>

            <div v-show="strParte === 'parafiscales'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Empresas prestadoras de servicios</h2></header>
                    <div class="panel-formulario__rejilla">
<?php array_map($tercero, array_values(array_diff(array_keys(EntidadForm::THIRD_PARTIES), ['representante']))); ?>
                        <div class="form-control">
                            <label class="form-label" for="entidad-operador">Operador de planilla</label>
                            <select v-if="blnAmsResponde" id="entidad-operador" v-model="objForm.operador">
                                <option value="" disabled>Seleccione</option>
<?php foreach (EntidadForm::OPERATORS as $operador) { ?>
                                <option value="<?= $operador ?>"><?= $operador ?></option>
<?php } ?>
                            </select>
                            <p v-else class="nota-ayuda">No hay conexión con AMS: el operador no se puede ver ni cambiar ahora.</p>
                        </div>
                    </div>
                </section>
            </div>

            <div v-show="strParte === 'correos'" class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Correos por módulo</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div v-for="modulo in arrModulos" :key="modulo.id" class="form-control">
                            <label class="form-label" :for="'entidad-correo-' + modulo.id">{{ modulo.name }}</label>
                            <input :id="'entidad-correo-' + modulo.id" type="text" v-model="objForm.correos[modulo.id]">
                        </div>
                    </div>
                </section>
            </div>
