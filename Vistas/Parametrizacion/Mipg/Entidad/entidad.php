<?php
/**
 * Parametrización > MIPG > Entidad: los datos de la entidad, las empresas de
 * parafiscales y el correo de cada módulo, en tres partes. Sin permiso de
 * escritura se muestran con _consulta.php. Datos y métodos:
 * assets/js/Parametrizacion/Mipg/entidad.js.
 */
headerAdmin($data);
$partes = ['entidad' => 'Información de la entidad', 'parafiscales' => 'Empresas de parafiscales', 'correos' => 'Correos por módulo'];
$obligatorio = '<span class="text-danger">*</span>';
?>
    <template v-if="blnListo">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? "Los campos con {$obligatorio} son obligatorios. Guardar aplica las tres partes." : 'Solo puede consultar los datos.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Partes de la configuración">
<?php foreach ($partes as $parte => $titulo) { ?>
            <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strParte === '<?= $parte ?>' }" :aria-checked="strParte === '<?= $parte ?>'" @click="strParte = '<?= $parte ?>'"><strong><?= $titulo ?></strong></button>
<?php } ?>
        </div>
<?php if ($data['editable']) { ?>
        <div v-show="strTercero" class="modal" @click.self="strTercero = ''">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Buscar tercero</h5>
                        <button type="button" @click="strTercero = ''" class="btn btn-close"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="formulario-fila">
                            <div class="form-control campo-xl">
                                <label class="form-label" for="entidad-buscar">Buscar</label>
                                <input id="entidad-buscar" ref="buscarTercero" type="search" v-model="strBuscar" placeholder="Documento o nombre" @keydown.enter="buscarTerceros()" @keydown.esc="strTercero = ''">
                            </div>
                            <div class="campo-accion"><button type="button" class="btn btn-primary" @click="buscarTerceros()">Buscar</button></div>
                        </div>
                        <div class="resumen-busqueda"><span>Clic en una fila para escogerla</span><span>{{ arrTerceros.length }} terceros{{ arrTerceros.length === 100 ? ' (los primeros; precise la búsqueda)' : '' }}</span></div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <tbody>
                                    <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" @click="elegirTercero(tercero)">
                                        <td class="fw-bold text-nowrap" style="width: 1%;">{{ tercero.document }}</td>
                                        <td>{{ tercero.name }}</td>
                                    </tr>
                                    <tr v-if="!arrTerceros.length"><td colspan="2" class="text-center">{{ isLoading ? 'Buscando…' : 'Ningún tercero activo coincide.' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<?php } ?>
        <?php /* Only this part scrolls: the note and the parts stay in place. */ ?>
        <div class="page-scroll-body">
<?php require __DIR__.($data['editable'] ? '/_formulario.php' : '/_consulta.php'); ?>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php footerAdmin($data); ?>
