<?php  headerAdmin($data); ?>
<div class="table-responsive">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Variable</th>
                <th>Estado</th>
                <?php if($data['inquilino'] !== null){ ?>
                <th>Origen</th>
                <?php } ?>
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
                <?php if($data['inquilino'] !== null){ ?>
                <td class="text-center"><?= htmlspecialchars($data['origen'][$strClave] ?? '') ?></td>
                <?php } ?>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<script>
    window.amsBridgeValores = <?= json_encode((object)($data['valores'] ?? []), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    window.amsBridgeInquilino = <?= json_encode($data['inquilino'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php if($data['inquilino'] !== null){ ?>
<p class="mb-2">
    Tokens del inquilino <strong><?= htmlspecialchars($data['inquilino']['dominio']) ?></strong>, guardados en el registro central.
    Un token vacío usa el de .env. Esquema, host y puerto son comunes a todos los inquilinos y solo se cambian en .env.
</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="ams-token-inquilino">Token de AMS (ams_token) &mdash; déjelo vacío para conservar el actual:</label>
        <input id="ams-token-inquilino" :type="isMostrar ? 'text' : 'password'" autocomplete="off" v-model="strToken" :placeholder="placeholderToken('ams_token')">
        <small class="text-danger" v-if="errores.token">{{errores.token}}</small>
    </div>
    <div class="form-control">
        <label class="form-label" for="ams-inbound-token-inquilino">Token entrante (ams_inbound_token) &mdash; déjelo vacío para conservar el actual:</label>
        <input id="ams-inbound-token-inquilino" :type="isMostrar ? 'text' : 'password'" autocomplete="off" v-model="strInboundToken" :placeholder="placeholderToken('ams_inbound_token')" :disabled="isRegenerar">
        <small class="text-danger" v-if="errores.inbound_token">{{errores.inbound_token}}</small>
        <label class="form-label">
            <input type="checkbox" v-model="isRegenerar"> Generar un nuevo token entrante
        </label>
        <small>Debe registrarse en el Admin de AMS.</small>
    </div>
</div>
<div class="d-flex gap-2 align-items-center mb-2">
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="guardar()">Guardar tokens del inquilino</button>
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="alternarMostrar()">{{ isMostrar ? 'Ocultar tokens' : 'Mostrar tokens' }}</button>
    <span v-if="mensaje" :class="mensajeOk ? 'text-success' : 'text-danger'">{{ mensaje }}</span>
</div>
<p class="mb-2">
    Cliente SSO del inquilino para ingresar con IDEAL.10 (lo imprime <code>php artisan identity:client</code> en AMS), guardado en el registro central.
    Un campo vacío usa la variable IDENTITY_* de .env. El emisor (IDENTITY_ISSUER) es común a todos los inquilinos y solo se cambia en .env. El modo de ingreso es de cada inquilino y se cambia en el servidor con php identity-configure --tenant=&lt;dominio&gt; --mode=idp, que antes comprueba estos datos.
</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="identity-client-id-inquilino">ID del cliente (identity_client_id):</label>
        <input id="identity-client-id-inquilino" type="text" autocomplete="off" v-model="identidad.identity_client_id" placeholder="Sin configurar: se usa IDENTITY_CLIENT_ID de .env">
        <small class="text-danger" v-if="erroresIdentidad.client_id">{{erroresIdentidad.client_id}}</small>
    </div>
    <div class="form-control">
        <label class="form-label" for="identity-client-secret-inquilino">Secreto del cliente (identity_client_secret) &mdash; déjelo vacío para conservar el actual:</label>
        <input id="identity-client-secret-inquilino" :type="isMostrarSecreto ? 'text' : 'password'" autocomplete="off" v-model="strSecretoCliente" :placeholder="identidad.identity_client_secret ? 'Configurado en el inquilino' : 'Sin configurar: se usa IDENTITY_CLIENT_SECRET de .env'">
        <small class="text-danger" v-if="erroresIdentidad.client_secret">{{erroresIdentidad.client_secret}}</small>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="identity-redirect-uri-inquilino">URI de retorno (identity_redirect_uri):</label>
        <input id="identity-redirect-uri-inquilino" type="text" autocomplete="off" v-model="identidad.identity_redirect_uri" placeholder="Sin configurar: se usa IDENTITY_REDIRECT_URI de .env">
        <small class="text-danger" v-if="erroresIdentidad.redirect_uri">{{erroresIdentidad.redirect_uri}}</small>
    </div>
    <div class="form-control">
        <label class="form-label" for="identity-entity-id-inquilino">ID de la entidad en AMS (identity_entity_id):</label>
        <input id="identity-entity-id-inquilino" type="text" autocomplete="off" v-model="identidad.identity_entity_id" placeholder="Sin configurar: se usa IDENTITY_ENTITY_ID de .env">
        <small class="text-danger" v-if="erroresIdentidad.entity_id">{{erroresIdentidad.entity_id}}</small>
    </div>
</div>
<div class="d-flex gap-2 align-items-center mb-2">
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="guardarIdentidad()">Guardar cliente SSO del inquilino</button>
    <button type="button" class="btn btn-primary" :disabled="isLoading" @click="alternarMostrarSecreto()">{{ isMostrarSecreto ? 'Ocultar secreto' : 'Mostrar secreto' }}</button>
    <span v-if="mensajeIdentidad" :class="mensajeIdentidadOk ? 'text-success' : 'text-danger'">{{ mensajeIdentidad }}</span>
</div>
<?php } else { ?>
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
<?php } ?>
<div v-if="strNuevoInbound" class="form-control">
    <label class="form-label">{{ inquilino ? 'Nuevo ams_inbound_token del inquilino (regístrelo en el Admin de AMS):' : 'Nuevo AMS_INBOUND_TOKEN (cópielo ahora, no se volverá a mostrar):' }}</label>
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
