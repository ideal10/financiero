<?php
/**
 * El formulario de Crear y Ver de un formato, un concepto o una columna
 * calculada. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_catalogos.js.
 *
 * @var array{catalogo: string} $data
 */
use Modules\Contabilidad\Exogena\Catalogo\CatalogoForm;

?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos</h2></header>
                        <div class="panel-formulario__rejilla">
<?php if ($data['catalogo'] === 'conceptos') { ?>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="formato">Formato<span class="text-danger">*</span></label>
                                <select id="formato" v-model="objForm.formato" :disabled="!isCodigoEditable">
                                    <option value="">Seleccione</option>
                                    <option v-if="objForm.formato && !arrFormatos.some((formato) => formato.code === objForm.formato)" :value="objForm.formato">{{ objForm.formato }} - (inactivo o eliminado)</option>
                                    <option v-for="formato in arrFormatos" :key="formato.code" :value="formato.code">{{ formato.code }} - {{ formato.name }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="codigo">Código<span class="text-danger">*</span></label>
                                <input type="text" id="codigo" v-model="objForm.codigo" maxlength="<?= CatalogoForm::CODE_LENGTH ?>" autocomplete="off" :disabled="!isCodigoEditable">
                            </div>
<?php } elseif ($data['catalogo'] === 'formatos') { ?>
                            <div class="form-control">
                                <label class="form-label" for="formato">Formato<span class="text-danger">*</span></label>
                                <input type="text" id="formato" v-model="objForm.formato" maxlength="<?= CatalogoForm::CODE_LENGTH ?>" placeholder="Por ejemplo: 1001" autocomplete="off" :disabled="!isCodigoEditable">
                            </div>
<?php } ?>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                                <input type="text" id="nombre" v-model="objForm.nombre" maxlength="<?= CatalogoForm::NAME_LENGTH ?>" autocomplete="off" :disabled="!isEditable">
                            </div>
                        </div>
<?php if ($data['catalogo'] !== 'columnas') { ?>
                        <p v-if="isEditable && objRegistro.used" class="celda-secundaria">Ya está en uso en la configuración: solo se puede cambiar su nombre.</p>
<?php } ?>
                    </section>
                    <section v-if="isEditable" class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Para guardar</h2></header>
<?php require dirname(__DIR__).'/_resumen_guardar.php'; ?>
                    </section>
                </div>
            </div>
        </div>
