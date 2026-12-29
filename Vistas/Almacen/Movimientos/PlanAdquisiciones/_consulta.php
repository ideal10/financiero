<?php
/**
 * Los datos de un PAA que no se edita, sus códigos y las solicitudes y los
 * certificados que lo usan.
 */
?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos registrados</h2></header>
<?php
    $paa = 'objPaa';
    require __DIR__.'/_datos.php';
?>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Códigos UNSPSC</h2>
                            <span class="panel-formulario__contador">{{ arrCodigos.length }}</span>
                        </header>
                        <ul v-if="arrCodigos.length" class="lista-rubros">
                            <li v-for="producto in arrCodigos" :key="producto.code">
                                <div class="lista-rubros__cuerpo"><strong>{{ producto.code }}</strong><span class="celda-secundaria">{{ producto.name || 'No existe en el catálogo' }}</span></div>
                            </li>
                        </ul>
                        <div v-else class="panel-formulario__vacio"><span>No tiene códigos registrados.</span></div>
                    </section>
                </div>
                <section v-if="objUso.requests.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Solicitudes en trámite</h2><span class="panel-formulario__contador">{{ objUso.requests.length }}</span></header>
                    <p class="m-0">Números {{ objUso.requests.map((solicitud) => solicitud.number).join(', ') }}.</p>
                </section>
                <section v-if="objUso.certificates.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Certificados</h2><span class="panel-formulario__contador">{{ objUso.certificates.length }}</span></header>
                    <div class="overflow-auto">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th>Número</th><th>Fecha</th><th>Valor solicitado</th></tr></thead>
                            <tbody>
                                <tr v-for="certificado in objUso.certificates" :key="certificado.id">
                                    <td class="text-center">{{ certificado.number }}</td>
                                    <td class="text-center">{{ dmy(certificado.date) }}</td>
                                    <td class="text-right text-nowrap">{{ $formatNumber(certificado.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
