<?php
    headerAdmin($data);
    getModal('modalTerceros');
?>
<div class="w-100 p-1">
    <!-- Filtros de búsqueda en una sola fila -->
    <div class="d-flex align-items-end">
        <div class="form-control w-15">
            <label class="form-label m-0" for="txtDocumentoTercero">
                CC / NIT tercero <span class="text-danger fw-bolder">*</span>
            </label>
            <input
                id="txtDocumentoTercero"
                type="text"
                v-model.trim="strDocumento"
                placeholder="Documento o doble clic"
                title="Digite la cédula o NIT y presione Enter, o haga doble clic para abrir el buscador de terceros"
                class="bg-warning cursor-pointer"
                @dblclick="abrirModalTercero"
                @keyup.enter="consultarContratos"
            >
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="txtNombreTercero">Tercero seleccionado</label>
            <input
                id="txtNombreTercero"
                type="text"
                v-model="strNombreTercero"
                placeholder="Nombre del tercero"
                title="Nombre del tercero seleccionado"
                disabled
            >
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="txtFechaInicial">
                Fecha inicial <span class="text-danger fw-bolder">*</span>
            </label>
            <input
                id="txtFechaInicial"
                type="date"
                v-model="strFechaInicial"
                title="Fecha inicial del periodo de contratos a certificar"
            >
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="txtFechaFinal">
                Fecha final <span class="text-danger fw-bolder">*</span>
            </label>
            <input
                id="txtFechaFinal"
                type="date"
                v-model="strFechaFinal"
                title="Fecha final del periodo de contratos a certificar"
            >
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="txtFechaExpedicion">Fecha de expedición</label>
            <input
                id="txtFechaExpedicion"
                type="date"
                v-model="strFechaExpedicion"
                title="Fecha de expedición del certificado y referencia para cargar la firma vigente"
                @change="onChangeFechaExpedicion"
            >
        </div>

        <div class="form-control justify-between w-15">
            <div></div>
            <button
                type="button"
                class="btn btn-primary"
                title="Consultar los contratos aprobados del tercero en el rango seleccionado"
                @click="consultarContratos"
            >
                Consultar
            </button>
        </div>
    </div>

    <!-- Firma del certificado (precargada de adm_firma o editable si no existe) -->
    <div class="d-flex align-items-end mt-1 pt-1 border-top">
        <div class="form-control w-50">
            <label class="form-label m-0" for="txtFirmaNombre">
                Firmante del certificado
                <span v-if="objFirma.tiene_firma" class="badge badge-success ms-1" title="Cargado automáticamente desde Administración → Firmas">
                    Firma parametrizada
                </span>
            </label>
            <input
                id="txtFirmaNombre"
                type="text"
                v-model.trim="strFirmaNombre"
                :readonly="objFirma.tiene_firma"
                :placeholder="objFirma.tiene_firma ? '' : 'Digite el nombre completo de quien certifica'"
                :title="objFirma.tiene_firma ? 'Firma precargada desde Administración → Firmas' : 'No existe una firma guardada para este documento; ingrese el nombre de quien firma'"
            >
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="txtFirmaCargo">Cargo del firmante</label>
            <input
                id="txtFirmaCargo"
                type="text"
                v-model.trim="strFirmaCargo"
                :readonly="objFirma.tiene_firma"
                :placeholder="objFirma.tiene_firma ? '' : 'Ej: Técnico Administrativo de Contratación'"
                :title="objFirma.tiene_firma ? 'Cargo precargado desde Administración → Firmas' : 'Ingrese el cargo que aparecerá en el certificado'"
            >
        </div>
    </div>

    <div class="mt-1 mb-1">
        <small v-if="!objFirma.tiene_firma" class="text-muted">
            No se encontró una firma activa para <strong>Certificados de contratos por tercero</strong> en <em>Administración → Firmas</em>; puede digitar el nombre y cargo manualmente antes de descargar el PDF.
        </small>
        <small v-else class="text-muted">
            La firma se precargó automáticamente desde <em>Administración → Firmas</em> para la fecha de expedición seleccionada.
        </small>
    </div>

    <!-- Resumen de consulta -->
    <div v-if="bConsultado && objTercero" class="d-flex justify-between align-items-center p-1 mb-1 bg-light border">
        <div>
            <strong>Tercero:</strong> {{ objTercero.nombre }}
            ({{ objTercero.tipo_documento_sigla }} {{ objTercero.documento_formateado }})
            &nbsp;|&nbsp;
            <strong>Contratos aprobados encontrados:</strong> {{ intTotalContratos }}
            &nbsp;|&nbsp;
            <strong>Valor total:</strong> {{ $formatNumber(dblValorTotal) }}
        </div>
        <button
            v-if="arrContratos.length > 0"
            type="button"
            class="btn btn-danger btn-sm"
            title="Generar y descargar el certificado en PDF con todos los contratos listados"
            @click="generarPdf"
        >
            Descargar Certificado PDF
        </button>
    </div>

    <!-- Tabla de vista previa de contratos -->
    <div class="table-responsive overflow-auto" style="height: 48vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Contrato</th>
                    <th>Tipo</th>
                    <th>Objeto</th>
                    <th>Fecha inicio</th>
                    <th>Fecha terminación</th>
                    <th class="text-right">Valor</th>
                    <th class="text-right">Porc. Ejec. (%)</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!bConsultado">
                    <td colspan="8" class="text-center p-2">
                        Haga doble clic en <strong>CC / NIT tercero</strong> para buscar un tercero, defina el rango de fechas y haga clic en <strong>Consultar</strong> para previsualizar los contratos a certificar.
                    </td>
                </tr>
                <tr v-else-if="arrContratos.length === 0">
                    <td colspan="8" class="text-center p-2">
                        No se encontraron contratos aprobados (sin adiciones) para el tercero en el rango de fechas seleccionado.
                    </td>
                </tr>
                <tr v-for="(item, index) in arrContratos" :key="item.id || index">
                    <td class="text-center fw-bold">{{ item.contrato_etiqueta }}</td>
                    <td>{{ item.tipo_contrato_nombre }}</td>
                    <td style="max-width: 380px;">{{ item.objeto }}</td>
                    <td class="text-center">{{ item.fecha_inicio_formato }}</td>
                    <td class="text-center">{{ item.fecha_terminacion_formato }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor) }}</td>
                    <td class="text-right">{{ item.porcentaje_ejecucion_formato }}%</td>
                    <td class="text-center">
                        <span
                            class="badge"
                            :class="item.estado_ejecucion === 'Finalizado' ? 'badge-success' : 'badge-warning'"
                        >
                            {{ item.estado_ejecucion }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>
