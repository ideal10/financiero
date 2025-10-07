<div v-show="isModalModulos" class="modal">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" ref="modalTitle">Nuevo módulo</h5>
                <button type="button" @click="isModalModulos=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column gap-2">
                    <div class="mb-3 uploadImg">
                        <img :src="strImagenUrl">
                        <label for="strImagen"><a class="btn btn-primary w-100">Cargar imagen</a></label>
                        <input class="d-none" type="file" id="strImagen" @change="uploadImagen"  accept="image/*"> 
                    </div>
                    <div class="form-control">
                        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
                        <input type="text">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Orden <span class="text-danger fw-bolder">*</span>:</label>
                        <input type="number">
                    </div>
                    <div class="d-flex">
                        
                    </div>
                    <div class="form-control">
                        <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
                        <select>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                        <textarea name="" id="" rows="5"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
