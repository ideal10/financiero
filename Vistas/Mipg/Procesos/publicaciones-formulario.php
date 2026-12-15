<?php
/**
 * Procesos › Publicaciones › Crear / Ver: the publication form, a Vue app
 * (assets/js/Mipg/Procesos/publicaciones.js) with the Markdown editor. Its
 * starting values go in a JSON script, read before Vue mounts, so nothing
 * the staff wrote is compiled as a Vue template.
 *
 * @var array{form: array<string, mixed>} $data
 */
headerAdmin($data);
?>
<script type="application/json" id="publication-form-data"><?= json_encode($data['form'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<div class="publication-form">
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="publication-title">Título <span class="text-danger fw-bolder">*</span>:</label>
            <input id="publication-title" type="text" v-model="title" maxlength="200">
            <p class="publication-error" v-if="errors.title">{{ errors.title }}</p>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="publication-starts">Fecha de publicación <span class="text-danger fw-bolder">*</span>:</label>
            <input id="publication-starts" type="date" v-model="startsOn">
            <p class="publication-error" v-if="errors.startsOn">{{ errors.startsOn }}</p>
        </div>
        <div class="form-control">
            <label class="form-label" for="publication-ends">Fecha de fin (opcional):</label>
            <input id="publication-ends" type="date" v-model="endsOn" :min="startsOn">
            <p class="publication-error" v-if="errors.endsOn">{{ errors.endsOn }}</p>
        </div>
        <div class="form-control">
            <label class="form-label" for="publication-importance">Importancia <span class="text-danger fw-bolder">*</span>:</label>
            <select id="publication-importance" v-model="importance">
                <option value="normal">Normal</option>
                <option value="important">Importante (se destaca en el inicio)</option>
                <option value="urgent">Urgente (se anuncia al iniciar sesión)</option>
            </select>
            <p class="publication-error" v-if="errors.importance">{{ errors.importance }}</p>
        </div>
        <div class="form-control">
            <label class="form-label" for="publication-published">Estado:</label>
            <select id="publication-published" v-model="published">
                <option :value="true">Publicada</option>
                <option :value="false">Borrador (no se muestra)</option>
            </select>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="publication-link">Enlace (opcional):</label>
            <input id="publication-link" type="url" v-model="link" placeholder="https://">
            <p class="publication-error" v-if="errors.link">{{ errors.link }}</p>
        </div>
        <div class="form-control">
            <label class="form-label" for="publication-image">Imagen de portada (JPG, PNG o WEBP, máx. 2 MB, opcional):</label>
            <input id="publication-image" type="file" accept="image/jpeg,image/png,image/webp" @change="pickCover">
            <div class="publication-cover" v-if="imageUrl && !removeImage && !image">
                <img :src="imageUrl" alt="Portada actual">
                <button type="button" class="btn btn-secondary" @click="removeImage = true">Quitar imagen</button>
            </div>
            <p class="publication-hint" v-if="removeImage">La imagen se quitará al guardar.</p>
            <p class="publication-error" v-if="errors.image">{{ errors.image }}</p>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label" for="content">Contenido:</label>
        <markdown-editor v-model="content" :upload-url="urls.image"></markdown-editor>
        <p class="publication-hint">Para pegar texto sin formato use Ctrl+Shift+V.</p>
    </div>
    <div class="publication-actions" v-if="canDelete">
        <button type="button" class="btn btn-danger" @click="remove()">Eliminar publicación</button>
    </div>
</div>
<?php footerAdmin($data); ?>
