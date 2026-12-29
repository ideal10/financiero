<?php
/**
 * Solicitudes del PAA > Visualizar, para quien solicita y para el
 * almacenista: el formulario mientras quien la hizo la pueda cambiar, o lo
 * solicitado; la revisión; y el certificado expedido.
 */
headerAdmin($data);
$canReview = ! empty($data['puede_revisar']);
?>
    <input type="hidden" value="<?= (int) $data['id'] ?>" ref="intId">
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
    <input type="hidden" value="<?= $canReview ? '1' : '0' ?>" ref="puedeRevisar">
    <template v-if="objSolicitud">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea" :class="{ 'nota-ayuda--alerta': objSolicitud.status === 'D' }">{{ notaVer }}</p>
            <estado-formulario v-if="isEditable || puedeCambiarCertificado" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Solicitud anterior" @click="ver(objVecinos.previous)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" :value="objSolicitud.number" aria-label="Número de la solicitud" readonly>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Solicitud siguiente" @click="ver(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta">{{ objSolicitud.type_name }} · Vigencia {{ objSolicitud.year }}</span>
                    <span class="badge" :class="claseEstado(objSolicitud.status)">{{ objSolicitud.status_name }}</span>
                    <span class="celda-secundaria">{{ dmy(objSolicitud.created_at.slice(0, 10)) }}</span>
                </div>
                <button type="button" class="btn btn-white btn-sm" @click="solicitudPdf()">PDF de la solicitud</button>
            </header>
<?php if (! $data['editable']) { ?>
            <dl class="datos-rubro">
                <div><dt>Solicita</dt><dd>{{ objSolicitud.employee?.name || 'Sin registrar' }}</dd></div>
                <div><dt>Cargo</dt><dd>{{ objSolicitud.employee?.position_name || '—' }}</dd></div>
                <div><dt>Registró</dt><dd>{{ objSolicitud.requester }}</dd></div>
            </dl>
<?php } ?>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section v-if="objCertificadoPaa" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Certificado {{ objCertificadoPaa.number }}</h2>
                        <span class="badge" :class="objCertificadoPaa.annulled ? 'badge-danger' : 'badge-success'">{{ objCertificadoPaa.annulled ? 'Anulado' : 'Expedido' }}</span>
<?php if ($data['revisor']) { ?>
                        <button type="button" class="btn btn-white btn-sm" @click="certificado()">PDF del certificado</button>
<?php } ?>
                    </header>
<?php if ($canReview) { ?>
                    <div v-if="puedeCambiarCertificado" class="formulario-fila">
                        <div class="form-control campo-md">
                            <label class="form-label" for="solicitud-fecha-certificado">Fecha del certificado</label>
                            <input id="solicitud-fecha-certificado" type="date" class="text-center" v-model="strFechaCertificado" :min="objSolicitud.year + '-01-01'" :max="objSolicitud.year + '-12-31'">
                        </div>
                    </div>
<?php } ?>
                    <dl class="datos-rubro">
                        <div v-if="!puedeCambiarCertificado"><dt>Fecha del certificado</dt><dd>{{ dmy(objCertificadoPaa.date) }}</dd></div>
                        <div><dt>Aprobó</dt><dd>{{ objSolicitud.reviewer }} · {{ dmy(objSolicitud.reviewed_at.slice(0, 10)) }}</dd></div>
                    </dl>
                </section>
<?php if ($data['tipo_solicitud'] === 'C') { ?>
                <section v-if="cambioPaa" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>El PAA cambió después de la solicitud</h2></header>
                    <p class="nota-ayuda nota-ayuda--alerta"><?= $data['editable']
                        ? 'El certificado sale con los datos del PAA al solicitarlo. Si debe llevar los actuales, guarde la solicitud de nuevo.'
                        : 'El certificado sale con los datos del PAA al solicitarlo. Si debe llevar los actuales, quien la hizo debe guardarla de nuevo.' ?></p>
<?php
    $columnas = ['Al solicitar', 'Actual'];
    require __DIR__.'/_cambios.php';
?>
                </section>
<?php } ?>
<?php if ($data['editable']) { ?>
                <section v-if="objPaa" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>PAA {{ objPaa.number }}</h2></header>
<?php require __DIR__.'/_solicitante.php'; ?>
                    <dl class="datos-rubro datos-rubro--fondo"><div class="datos-rubro__completo"><dt>Descripción</dt><dd>{{ objPaa.description }}</dd></div></dl>
                </section>
<?php require __DIR__.($data['tipo_solicitud'] === 'C' ? '/_certificado.php' : '/_modificacion.php'); ?>
<?php } else {
    require __DIR__.'/_consulta.php';
} ?>
<?php if ($canReview) { ?>
                <section v-if="puedeResolver" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Revisión</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="solicitud-observacion">Observación, si la devuelve <span class="celda-secundaria">{{ strObservacion.length }}/500</span></label>
                            <textarea id="solicitud-observacion" ref="observacion" class="form-textarea" rows="2" maxlength="500" placeholder="Qué debe corregir quien la solicitó" v-model="strObservacion"></textarea>
                        </div>
                    </div>
                    <footer class="panel-formulario__pie">
                        <button type="button" class="btn btn-white" @click="devolver()">Devolver para corregir</button>
                        <button type="button" class="btn btn-primary" @click="aprobar()">Aprobar</button>
                    </footer>
                </section>
<?php } ?>
            </div>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php
if ($data['editable']) {
    require __DIR__.'/_empleados.php';
}
footerAdmin($data);
?>
