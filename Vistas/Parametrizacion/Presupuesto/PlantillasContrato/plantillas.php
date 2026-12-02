<?php headerAdmin($data); ?>
    <p class="fw-normal m-0 mb-2">
        Documentos de Word (.docx) que usa el registro de contratos para generar el acta de inicio y la minuta.
        Cada entidad carga sus propias plantillas; si una plantilla no está cargada, ese documento no se puede generar.
    </p>
    <input type="file" ref="archivo" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="d-none" @change="save($event)">
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Plantilla</th>
                    <th>Estado</th>
                    <th>Última actualización</th>
                    <th>Tamaño</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="plantilla in arrPlantillas" :key="plantilla.key">
                    <td>{{ plantilla.label }}</td>
                    <td class="text-center">
                        <span :class="plantilla.stored ? 'badge-success' : 'badge-danger'" class="badge">{{ plantilla.stored ? 'Cargada' : 'Sin cargar' }}</span>
                    </td>
                    <td class="text-center">{{ formatDate(plantilla.updated_at) }}</td>
                    <td class="text-center">{{ formatSize(plantilla.size) }}</td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                            <button type="button" @click="selectFile(plantilla)" class="btn btn-sm btn-primary btn-primary-hover d-flex justify-between align-items-center">
                                <span>{{ plantilla.stored ? 'Reemplazar' : 'Subir' }}</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-320v-326L336-542l-56-58 200-200 200 200-56 58-104-104v326h-80ZM240-160q-33 0-56.5-23.5T160-240v-120h80v120h480v-120h80v120q0 33-23.5 56.5T720-160H240Z"/></svg>
                            </button>
                            <a v-if="plantilla.stored" :href="plantilla.download_url" class="btn btn-sm btn-white btn-primary-hover d-flex justify-between align-items-center">
                                <span>Descargar</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-320 280-520l56-58 104 104v-326h80v326l104-104 56 58-200 200ZM240-160q-33 0-56.5-23.5T160-240v-120h80v120h480v-120h80v120q0 33-23.5 56.5T720-160H240Z"/></svg>
                            </a>
                            <button v-if="plantilla.stored" type="button" @click="remove(plantilla)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                <span>Eliminar</span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
