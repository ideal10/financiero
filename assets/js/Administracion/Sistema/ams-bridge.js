const app = {
	data() {
		return {
            isLoading:false,
            resultado:null,
            strScheme:window.amsBridgeValores.AMS_SCHEME || "https",
            strHost:window.amsBridgeValores.AMS_HOST || "",
            strPort:window.amsBridgeValores.AMS_PORT || "443",
            strToken:"",
            inquilino:window.amsBridgeInquilino || null,
            strInboundToken:"",
            isMostrar:false,
            identidad:(window.amsBridgeInquilino && window.amsBridgeInquilino.identidad) || {},
            strSecretoCliente:"",
            isMostrarSecreto:false,
            erroresIdentidad:{},
            mensajeIdentidad:"",
            mensajeIdentidadOk:false,
            isRegenerar:false,
            strNuevoInbound:"",
            errores:{},
            mensaje:"",
            mensajeOk:false,
		}
	},
	methods: {
        guardar:async function(){
            this.isLoading = true;
            this.errores = {};
            this.mensaje = "";
            this.strNuevoInbound = "";
            try{
                const data = this.inquilino
                    ? {token:this.strToken,inbound_token:this.isRegenerar ? "" : this.strInboundToken,regenerar_inbound:this.isRegenerar}
                    : {scheme:this.strScheme,host:this.strHost,port:this.strPort,token:this.strToken,regenerar_inbound:this.isRegenerar};
                const response = await fetch(base_url+"/Administracion/Sistema/AmsBridge/guardar",{method:"POST",body:JSON.stringify(data)});
                const objData = await response.json();
                this.mensaje = objData.msg;
                this.mensajeOk = objData.status;
                if(objData.status){
                    if(this.inquilino){
                        if(this.strToken){ this.inquilino.ams_token = true; }
                        if(this.strInboundToken || objData.inbound_token){ this.inquilino.ams_inbound_token = true; }
                        this.strInboundToken = "";
                        this.isMostrar = false;
                    }
                    this.strToken = "";
                    this.isRegenerar = false;
                    this.strNuevoInbound = objData.inbound_token || "";
                }else{
                    this.errores = objData.errores || {};
                }
            }catch(e){
                this.mensaje = "No se pudo completar la solicitud.";
                this.mensajeOk = false;
            }
            this.isLoading = false;
        },
        placeholderToken:function(clave){
            return this.inquilino && this.inquilino[clave] ? "Configurado en el inquilino" : "Sin configurar: se usa el de .env";
        },
        // The tenant's tokens are fetched only on an explicit "Mostrar"; hiding them again clears the fields.
        alternarMostrar:async function(){
            if(this.isMostrar){
                this.isMostrar = false;
                this.strToken = "";
                this.strInboundToken = "";
                return;
            }
            this.isLoading = true;
            this.mensaje = "";
            try{
                const response = await fetch(base_url+"/Administracion/Sistema/AmsBridge/revelar",{method:"POST"});
                const objData = await response.json();
                if(objData.status){
                    this.strToken = objData.token;
                    this.strInboundToken = objData.inbound_token;
                    this.isMostrar = true;
                }else{
                    this.mensaje = objData.msg;
                    this.mensajeOk = false;
                }
            }catch(e){
                this.mensaje = "No se pudo completar la solicitud.";
                this.mensajeOk = false;
            }
            this.isLoading = false;
        },
        // The tenant's SSO client: a blank secret keeps the saved one.
        guardarIdentidad:async function(){
            this.isLoading = true;
            this.erroresIdentidad = {};
            this.mensajeIdentidad = "";
            try{
                const data = {
                    client_id:this.identidad.identity_client_id,
                    client_secret:this.strSecretoCliente,
                    redirect_uri:this.identidad.identity_redirect_uri,
                    entity_id:this.identidad.identity_entity_id,
                };
                const response = await fetch(base_url+"/administracion/sistema/ams-bridge/guardar-identidad",{method:"POST",body:JSON.stringify(data)});
                const objData = await response.json();
                this.mensajeIdentidad = objData.msg;
                this.mensajeIdentidadOk = objData.status;
                if(objData.status){
                    if(this.strSecretoCliente){ this.identidad.identity_client_secret = true; }
                    this.strSecretoCliente = "";
                    this.isMostrarSecreto = false;
                }else{
                    this.erroresIdentidad = objData.errores || {};
                }
            }catch(e){
                this.mensajeIdentidad = "No se pudo completar la solicitud.";
                this.mensajeIdentidadOk = false;
            }
            this.isLoading = false;
        },
        // The secret is fetched only on an explicit "Mostrar secreto"; hiding it again clears the field.
        alternarMostrarSecreto:async function(){
            if(this.isMostrarSecreto){
                this.isMostrarSecreto = false;
                this.strSecretoCliente = "";
                return;
            }
            this.isLoading = true;
            this.mensajeIdentidad = "";
            try{
                const response = await fetch(base_url+"/administracion/sistema/ams-bridge/revelar-identidad",{method:"POST"});
                const objData = await response.json();
                if(objData.status){
                    this.strSecretoCliente = objData.client_secret;
                    this.isMostrarSecreto = true;
                }else{
                    this.mensajeIdentidad = objData.msg;
                    this.mensajeIdentidadOk = false;
                }
            }catch(e){
                this.mensajeIdentidad = "No se pudo completar la solicitud.";
                this.mensajeIdentidadOk = false;
            }
            this.isLoading = false;
        },
        comprobar:async function(){
            this.isLoading = true;
            this.resultado = null;
            try{
                const response = await fetch(base_url+"/Administracion/Sistema/AmsBridge/comprobar",{method:"POST"});
                this.resultado = await response.json();
            }catch(e){
                this.resultado = {ok:false,message:"No se pudo completar la solicitud."};
            }
            this.isLoading = false;
        },
	}
};
Vue.createApp(app).mount("#myapp");
