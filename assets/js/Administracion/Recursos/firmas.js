import Button from "../../Components/button.js";
const app = {
	components:{
		"app-button":Button
	},
	data() {
		return {
			//Otros
            isLoading:false,

			//Modales
			isModalUsuarios:false,

			//Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
			arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",

			//Variables
            strNombre:"",
            strFecha:new Date().toISOString().split("T")[0],
            objUsuario:{nombre:"",documento:"", orden:"0"},
            intConsecutivo:"",
            intEstado:1,
            intModulo:"",
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrModulos:[],
		};
	},
	mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
        }
	},
	methods: {
        save:async function(){
            const vueObj = this;
            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("nombre",vueObj.strNombre);
                    formData.append("fecha",vueObj.strFecha);
                    formData.append("detalle",JSON.stringify(vueObj.arrDetalle));
                    formData.append("estado",vueObj.intEstado);
                    formData.append("modulo",vueObj.intModulo);
                    formData.append("consecutivo",vueObj.intConsecutivo);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Recursos/Firmas/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/administracion/recursos/firmas/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        vueObj.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getData:async function(){
            const formData = new FormData();
            formData.append("codigo",this.intConsecutivo);
            const response = await fetch(base_url+"/Administracion/Recursos/Firmas/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrModulos = objData.modulos;
        },

		getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Recursos/Firmas/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

		getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Recursos/Firmas/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = objData.data.id;
                this.strFecha = objData.data.fecha;
                this.strNombre = objData.data.nombre;
                this.intEstado = objData.data.estado;
                this.intModulo = objData.data.modulo_id;
                this.arrModulos = objData.modulos;
                this.arrDetalle = objData.data.detalle;
            }else{
                window.location.href=base_url+'/administracion/recursos/firmas/ver/'+objData.consecutivo;
            }
        },

        selectItem:function ({...data},type=""){
            this.objUsuario = data;
            this.isModalUsuarios = false;
        },

        addItem:function(){
            const vue = this;
            if(this.objUsuario.documento == ""){
                Swal.fire("Atención!","Debe seleccionar un firmante","warning");
                return false;
            }
            const hoy = new Date().toISOString().split("T")[0];

            const anioActual = new Date().getFullYear();
            const ultimoDiaAnio = `${anioActual}-12-31`;

            const nuevoItem = JSON.parse(JSON.stringify(this.objUsuario));
            nuevoItem.firma_digital = "";
            nuevoItem.orden = "0";
            nuevoItem.fecha_inicial = hoy;
            nuevoItem.fecha_final = ultimoDiaAnio;
            this.arrDetalle.push(nuevoItem);

            this.objUsuario.documento = "";
            this.objUsuario.nombre = "";
        },

        delItem:function(data){
            let index = this.arrDetalle.findIndex(function(e){
                return e.id == data.id;
            });
            this.arrDetalle.splice(index,1);
        },

        view:function(id){
            window.location.href=base_url+'/administracion/recursos/firmas/ver/'+id
        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/administracion/recursos/firmas/ver/'+id;
        },
	}
};
Vue.createApp(app).mount("#myapp");