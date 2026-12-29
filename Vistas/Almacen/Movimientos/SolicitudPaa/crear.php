<?php
/**
 * Solicitudes del PAA > Crear: qué se solicita, quién, sobre cuál PAA y los datos
 * de ese tipo de solicitud (_certificado.php o _modificacion.php).
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija qué solicita, quién lo hace y sobre cuál PAA. Al guardarla puede descargarla en PDF para firmarla. La solicitud queda pendiente hasta que el almacenista la apruebe; mientras tanto puede cambiarla.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Qué solicita?</h2></header>
                <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de solicitud">
                    <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTipo === 'C' }" :aria-checked="strTipo === 'C'" @click="strTipo = 'C'">
                        <strong>Certificado</strong><span>Certificar todo o parte del valor en la vigencia de un PAA.</span>
                    </button>
                    <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTipo === 'M' }" :aria-checked="strTipo === 'M'" @click="strTipo = 'M'">
                        <strong>Modificación</strong><span>Cambiar los datos de un PAA, aunque ya tenga certificados.</span>
                    </button>
                </div>
<?php require __DIR__.'/_solicitante.php'; ?>
                <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objPaa }" role="button" tabindex="0" @click="abrirPaas()" @keyup.enter="abrirPaas()">
                    <span class="selector-catalogo__etiqueta">PAA<span class="text-danger">*</span></span>
                    <span v-if="objPaa" class="selector-catalogo__valor"><strong>{{ objPaa.number }} · {{ objPaa.year }}</strong>{{ objPaa.description }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar por código, descripción o responsable</span>
                </div>
            </section>
            <template v-if="objPaa && strTipo === 'C'">
<?php require __DIR__.'/_certificado.php'; ?>
            </template>
            <template v-if="objPaa && strTipo === 'M'">
<?php require __DIR__.'/_modificacion.php'; ?>
            </template>
        </div>
    </div>

    <div v-show="blnModalPaas" class="modal" @click.self="blnModalPaas = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Elegir el PAA</h5>
                    <button type="button" @click="blnModalPaas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-sm">
                            <label class="form-label" for="solicitud-paa-vigencia">Vigencia</label>
                            <select id="solicitud-paa-vigencia" v-model="strVigenciaPaas" @change="getPaas()">
                                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-xl">
                            <label class="form-label" for="solicitud-paa-buscar">Buscar</label>
                            <input id="solicitud-paa-buscar" ref="buscarPaa" type="search" v-model="strBuscarPaa" placeholder="Código, descripción o responsable" @input="buscarPaasConPausa()" @keydown.esc="blnModalPaas = false">
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Clic en una fila para elegirla. Se muestran hasta 50 resultados.</span></div>
                    <div class="overflow-auto max-vh-50">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th>Código</th><th>Descripción</th><th>Valor en la vigencia</th><th>Disponible</th></tr></thead>
                            <tbody>
                                <tr v-for="paa in arrPaas" :key="paa.id" class="cursor-pointer" :class="{ 'fila-seleccionada': objPaa?.id === paa.id }" @click="elegirPaa(paa)">
                                    <td class="fw-bold text-center text-nowrap" style="width: 1%;">{{ paa.number }}</td>
                                    <td>{{ paa.description }}<div class="celda-secundaria">{{ paa.responsible }}</div></td>
                                    <td class="text-right text-nowrap">{{ $formatNumber(paa.current_year) }}</td>
                                    <td class="text-right text-nowrap">{{ $formatNumber(paa.available) }}</td>
                                </tr>
                                <tr v-if="!arrPaas.length"><td colspan="4" class="text-center">{{ blnBuscandoPaas ? 'Buscando…' : 'Ningún PAA activo coincide.' }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php
require __DIR__.'/_empleados.php';
footerAdmin($data);
?>
