<?php
/**
 * Lo que pide una solicitud que esta pantalla no edita: los datos del
 * certificado, o lo que cambia del PAA, antes y después.
 */
?>
<?php if ($data['tipo_solicitud'] === 'C') { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Certificado solicitado</h2></header>
<?php require __DIR__.'/_saldo.php'; ?>
                        <dl class="datos-rubro">
                            <div><dt>Fecha solicitada</dt><dd>{{ dmy(objSolicitud.certificate_date) }}</dd></div>
                            <div><dt>Valor a certificar</dt><dd class="fw-bold">{{ $formatNumber(objSolicitud.value) }}</dd></div>
                        </dl>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Información complementaria</dt><dd>{{ objSolicitud.complement || '—' }}</dd></div>
                        </dl>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Códigos UNSPSC que se certifican</h2>
                            <span class="panel-formulario__contador">{{ codigosSolicitados.length }}</span>
                        </header>
                        <p v-if="puedeResolver || puedeCambiarCertificado" class="nota-ayuda">Marque los códigos que ingresan al almacén.</p>
                        <ul class="lista-rubros">
                            <li v-for="producto in codigosSolicitados" :key="producto.code">
                                <div class="lista-rubros__cuerpo"><strong>{{ producto.code }}</strong><span class="celda-secundaria">{{ producto.name || 'No existe en el catálogo' }}</span></div>
                                <label v-if="puedeResolver || puedeCambiarCertificado" class="form-switch" :for="'solicitud-almacen-' + producto.code" :aria-label="'El código ' + producto.code + ' ingresa al almacén'">
                                    <input :id="'solicitud-almacen-' + producto.code" type="checkbox" :value="producto.code" v-model="arrAlmacen">
                                    <span></span>
                                </label>
                                <span v-else-if="objCertificadoPaa?.warehouse.includes(producto.code)" class="badge badge-success">Ingresa al almacén</span>
                            </li>
                        </ul>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>PAA {{ objPaa.number }} al solicitar el certificado</h2></header>
                    <dl class="datos-rubro">
                        <div v-for="dato in arrDatosPaa" :key="dato.label" :class="{ 'datos-rubro__completo': dato.label === 'Descripción' }"><dt>{{ dato.label }}</dt><dd>{{ dato.value || '—' }}</dd></div>
                    </dl>
                </section>
<?php } else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Lo que cambia del PAA {{ objPaa.number }}</h2>
                        <span class="panel-formulario__contador">{{ arrCambios.length }}</span>
                    </header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>PAA</dt><dd>{{ objPaa.description }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Motivo</dt><dd>{{ objSolicitud.reason }}</dd></div>
                    </dl>
<?php
    $columnas = ['Antes', 'Después'];
    require __DIR__.'/_cambios.php';
?>
                </section>
<?php } ?>
