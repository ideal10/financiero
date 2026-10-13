<?php  headerAdmin($data); ?>
<div class="table-responsive">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Variable</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($data['config'] as $strClave => $isConfigurado){ ?>
            <tr>
                <td><?= htmlspecialchars($strClave) ?></td>
                <td class="text-center">
                    <span class="badge <?= $isConfigurado ? 'badge-success' : 'badge-danger' ?>">
                        <?= $isConfigurado ? 'Configurado' : 'No configurado' ?>
                    </span>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<script>
    window.amsBridgeValores = <?= json_encode((object)($data['valores'] ?? []), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Esquema:</label>
        <select v-model="strScheme">
            <option value="https">https</option>
            <option value="http">http</option>
        </select>
        <small class="text-danger" v-if="errores.scheme">{{errores.scheme}}</small>
    </div>
    <div class="form-control">
        <label class="form-label">Host de AMS:</label>
        <input type="text" v-model="strHost">
        <small class="text-danger" v-if="errores.host">{{errores.host}}</small>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Puerto:</label>
        <input type="number" min="1" max="65535" v-model="strPort">
        <small class="text-danger" v-if="errores.port">{{errores.port}}</small>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Token de AMS (AMS_TOKEN) &mdash; solo escritura, déjelo vacío para conservar el actual:</label>
        <input type="password" autocomplete="off" v-model="strToken">
        <small class="text-danger" v-if="errores.token">{{errores.token}}</small>
    </div>
    <div class="form-control">
        <label class="form-label">
            <input type="checkbox" v-model="isRegenerar"> Generar un nuevo token entrante (AMS_INBOUND_TOKEN)
        </label>
        <small>Se muestra una sola vez; debe registrarse en el Admin de AMS.</small>
    </div>
</div>
<div class="d-flex gap-2 align-items-center mb-2">
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="guardar()">Guardar configuración</button>
    <span v-if="mensaje" :class="mensajeOk ? 'text-success' : 'text-danger'">{{ mensaje }}</span>
</div>
<div v-if="strNuevoInbound" class="form-control">
    <label class="form-label">Nuevo AMS_INBOUND_TOKEN (cópielo ahora, no se volverá a mostrar):</label>
    <input type="text" readonly :value="strNuevoInbound" onfocus="this.select()">
</div>
<div class="d-flex gap-2 align-items-center">
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="comprobar()">Comprobar conexión con AMS</button>
    <span v-if="isLoading">Comprobando...</span>
    <span v-else-if="resultado !== null" :class="resultado.ok ? 'text-success' : 'text-danger'">
        {{ resultado.ok ? 'Conexión correcta (' + resultado.latency_ms + ' ms)' : 'Falló: ' + resultado.message }}
    </span>
</div>
<?php footerAdmin($data); ?>
