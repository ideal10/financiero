const app = {
	data() {
		return {
            isLoading:false,
            resultado:null,
            strScheme:window.amsBridgeValores.AMS_SCHEME || "https",
            strHost:window.amsBridgeValores.AMS_HOST || "",
            strPort:window.amsBridgeValores.AMS_PORT || "443",
            strToken:"",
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
                const data = {scheme:this.strScheme,host:this.strHost,port:this.strPort,token:this.strToken,regenerar_inbound:this.isRegenerar};
                const response = await fetch(base_url+"/Administracion/Sistema/AmsBridge/guardar",{method:"POST",body:JSON.stringify(data)});
                const objData = await response.json();
                this.mensaje = objData.msg;
                this.mensajeOk = objData.status;
                if(objData.status){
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
