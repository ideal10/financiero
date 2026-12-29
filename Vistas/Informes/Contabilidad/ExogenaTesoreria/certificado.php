<?php
/**
 * Formatos Exógena Tesorería > Certificado de ingresos y retenciones (formato
 * 220). Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_certificado.js.
 *
 * @var array{certificado: string, formato: string, hoy: string, exogenas: list<array{id: string, vigencia: string, descripcion: string}>} $data
 */
$escapar = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" data-certificado value="<?= $escapar($data['certificado']) ?>">
    <p class="nota-ayuda" role="status">{{ strAviso }}</p>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label" for="exogena">Exógena <?= $escapar($data['formato']) ?><span class="text-danger">*</span></label>
            <select id="exogena" v-model="strExogena" @change="cargarTerceros()">
                <option value="">Seleccione</option>
<?php foreach ($data['exogenas'] as $exogena) { ?>
                <option value="<?= $escapar($exogena['id']) ?>"><?= $escapar($exogena['vigencia'].' - '.$exogena['descripcion']) ?></option>
<?php } ?>
            </select>
        </div>
        <div class="form-control campo-xl" v-if="!objCertificado">
            <label class="form-label" for="buscar">Buscar tercero</label>
            <input type="search" id="buscar" v-model="strBuscar" placeholder="Documento o nombre">
        </div>
        <div class="form-control campo-accion" v-else>
            <button type="button" class="btn btn-md btn-primary" @click="objCertificado = null">Cambiar tercero</button>
        </div>
    </div>
    <template v-if="objCertificado">
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <div class="panel-formulario__encabezado">
                        <h2>Certificado de ingresos y retenciones por rentas de trabajo y de pensiones. Año gravable {{ objCertificado.vigencia }}</h2>
                        <span class="panel-formulario__contador">Formulario 220</span>
                    </div>
                    <dl class="datos-rubro">
                        <div><dt>5. NIT del retenedor</dt><dd>{{ objCertificado.retenedor.nit }}</dd></div>
                        <div><dt>6. DV</dt><dd>{{ objCertificado.retenedor.sigla }}</dd></div>
                        <div><dt>11. Razón social</dt><dd>{{ objCertificado.retenedor.razonsocial }}</dd></div>
                        <div><dt>24. Tipo de documento</dt><dd>{{ objCertificado.tercero.tipo_documento }}</dd></div>
                        <div><dt>25. Número de identificación</dt><dd>{{ objCertificado.tercero.documento }}</dd></div>
                        <div><dt>26. Primer apellido</dt><dd>{{ objCertificado.tercero.primer_apellido }}</dd></div>
                        <div><dt>27. Segundo apellido</dt><dd>{{ objCertificado.tercero.segundo_apellido }}</dd></div>
                        <div><dt>28. Primer nombre</dt><dd>{{ objCertificado.tercero.primer_nombre }}</dd></div>
                        <div><dt>29. Otros nombres</dt><dd>{{ objCertificado.tercero.segundo_nombre }}</dd></div>
                        <div><dt>30. Periodo de la certificación</dt><dd>{{ objCertificado.vigencia }}-01-01 a {{ objCertificado.vigencia }}-12-31</dd></div>
                        <div><dt>32. Fecha de expedición</dt><dd><?= $escapar($data['hoy']) ?></dd></div>
                        <div><dt>33. Lugar donde se practicó la retención</dt><dd>{{ objCertificado.retenedor.razonsocial }}</dd></div>
                        <div><dt>34. Cód. Dpto.</dt><dd>{{ objCertificado.retenedor.depto }}</dd></div>
                        <div><dt>35. Cód. Municipio</dt><dd>{{ objCertificado.retenedor.mnpio }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <div class="panel-formulario__encabezado"><h2>Conceptos de los ingresos y de los aportes</h2></div>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr><th>Concepto de los ingresos</th><th class="text-center" style="width:1%">Casilla</th><th class="text-right" style="width:1%">Valor</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="(dato, i) in objCertificado.tercero.columnas_ingresos" :key="'i' + i">
                                    <td>{{ dato.nombre }}</td>
                                    <td class="text-center">{{ dato.renglon }}</td>
                                    <td class="text-right text-nowrap">{{ dinero(dato.valor) }}</td>
                                </tr>
                                <tr class="fw-bold">
                                    <td>{{ strTotalIngresos }}</td>
                                    <td class="text-center">{{ objCertificado.tercero.renglon_ingreso }}</td>
                                    <td class="text-right text-nowrap">{{ dinero(objCertificado.tercero.total_ingresos) }}</td>
                                </tr>
                            </tbody>
                            <thead>
                                <tr><th>Concepto de los aportes</th><th class="text-center">Casilla</th><th class="text-right">Valor</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="(dato, i) in objCertificado.tercero.columnas_aportes" :key="'a' + i" :class="{ 'fw-bold': dato.renglon === objCertificado.tercero.renglon_aporte }">
                                    <td>{{ dato.nombre }}</td>
                                    <td class="text-center">{{ dato.renglon }}</td>
                                    <td class="text-right text-nowrap">{{ dinero(dato.valor) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="panel-formulario">
                    <div class="panel-formulario__encabezado"><h2>Datos a cargo del trabajador o pensionado</h2></div>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr><th>Concepto de otros ingresos</th><th class="text-center" style="width:1%">Valor recibido</th><th class="text-center" style="width:1%">Valor retenido</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="(dato, i) in objCertificado.empleado" :key="i">
                                    <td>{{ dato.nombre }}</td>
                                    <td class="text-center">{{ dato.renglon1 }}</td>
                                    <td class="text-center">{{ dato.renglon2 }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="nota-ayuda">El PDF lleva además las casillas que diligencia el trabajador (bienes poseídos, deudas, dependiente económico) y la declaración de no obligado a declarar renta.</p>
                </section>
            </div>
        </div>
    </template>
    <template v-else>
        <div class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr><th style="width:1%">Documento</th><th>Nombre</th></tr>
                </thead>
                <tbody>
                    <tr v-for="tercero in arrVisibles" :key="tercero.documento" tabindex="0" @dblclick="ver(tercero)" @keyup.enter="ver(tercero)">
                        <td class="text-nowrap">{{ tercero.documento }}</td>
                        <td>{{ tercero.nombre }}</td>
                    </tr>
                    <tr v-if="!arrVisibles.length">
                        <td colspan="2" class="text-center">{{ strVacio }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
<?php footerAdmin($data); ?>
