<?php
/**
 * Registro de contratos: el historial de un documento, con todas sus versiones,
 * para verlas, eliminarlas o restaurarlas. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_anexos.js.
 */
?>
    <div v-if="objHistorial" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historial: {{ objHistorial.label }}</h5>
                    <button type="button" @click="objHistorial = null" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Nombre</th>
                                    <th>Subido por</th>
                                    <th style="width: 1%;">Subido el</th>
                                    <th>Estado</th>
                                    <th style="width: 1%;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="version in arrHistorial[objHistorial.key] ?? []" :key="version.file">
                                    <td>{{ version.name }}</td>
                                    <td>{{ version.uploadedBy || '—' }}</td>
                                    <td class="text-center text-nowrap">{{ fechaHora(version.uploadedOn) }}</td>
                                    <td>
                                        <span v-if="version.status == 'N'" class="badge badge-danger">Eliminado</span>
                                        <span v-else-if="version.current" class="badge badge-success">{{ objHistorial.many ? 'Activo' : 'Actual' }}</span>
                                        <span v-else class="badge badge-warning">Anterior</span>
                                        <small v-if="version.status == 'N'" class="d-block">por {{ version.deletedBy || '—' }} el {{ fechaHora(version.deletedOn) }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex" style="gap: 4px;">
                                            <a v-if="version.url" :href="version.url" target="_blank" rel="noopener" class="btn btn-primary btn-sm text-white">Ver</a>
                                            <button v-if="version.status != 'N'" type="button" class="btn btn-danger btn-sm" :disabled="!isEditable" @click="cambiarArchivo('eliminar', objHistorial, version)">Eliminar</button>
                                            <button v-else type="button" class="btn btn-success btn-sm" :disabled="!isEditable" @click="cambiarArchivo('restaurar', objHistorial, version)">Restaurar</button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
