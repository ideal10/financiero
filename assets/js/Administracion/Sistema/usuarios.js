import Button from "../../Components/button.js";
const app = {
	components:{
		"app-button":Button
	},
	data() {
		return {
			//Otros
            isLoading:false,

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
            strUsuario:"",
            strCorreo:"",
            strDocumento:"",
            strContrasena:"",
            intConsecutivo:"",
            intEstado:1,
            intPerfil:"",
            errores:[],
            arrConsecutivos:[],
            arrPermisos:[],
            arrPerfiles:[],
            strImagen:"",
			strImagenUrl:base_url+"/assets/img/usuario_defecto.png",
            isCheckR:false,
            isCheckW:false,
            isCheckU:false,
            isCheckD:false,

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
                    formData.append("usuario",vueObj.strUsuario);
                    formData.append("correo",vueObj.strCorreo);
                    formData.append("documento",vueObj.strDocumento);
                    formData.append("contrasena",vueObj.strContrasena);
                    formData.append("imagen",vueObj.strImagen);
                    formData.append("perfil",vueObj.intPerfil);
                    formData.append("estado",vueObj.intEstado);
                    formData.append("permisos",JSON.stringify(vueObj.arrPermisos));
                    formData.append("consecutivo",vueObj.intConsecutivo);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/administracion/sistema/usuarios/ver/'+objData.id;
                            },1500);
                        }else{
                            vueObj.getEdit();
                        }
                    }else{
                        vueObj.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },
        setPermisos:function(type="modulo",data=[],permiso){
            if(type=="todo"){
                this.forEach
                for (let i = 0; i < this.arrPermisos.data.length; i++) {
                    const modulo = this.arrPermisos.data[i];
                    modulo[permiso] = this.arrPermisos[permiso];
                    modulo.niveles[permiso] = modulo[permiso];

                    modulo.niveles.data.forEach(nivel=>{
                        nivel[permiso] = modulo[permiso];
                        nivel.opciones.data.forEach(opcion=>{
                            opcion[permiso] = modulo[permiso];
                        });

                        nivel.secciones.data.forEach(seccion=>{
                            seccion[permiso] = modulo[permiso];
                            seccion.opciones.data.forEach(opcion=>{
                                opcion[permiso] = modulo[permiso];
                            });
                        });
                    });
                }
            }else if(type=="modulo"){
                data.niveles[permiso] = data[permiso];
                data.niveles.data.forEach(nivel=>{
                    nivel[permiso] = data[permiso];

                    nivel.opciones.data.forEach(opcion=>{
                        opcion[permiso] = data[permiso];
                    });

                    nivel.secciones.data.forEach(seccion=>{
                        seccion[permiso] = data[permiso];
                        seccion.opciones.data.forEach(opcion=>{
                            opcion[permiso] = data[permiso];
                        });
                    });
                });
            }else if(type=="niveles"){
                data.data.forEach(nivel=>{
                    nivel[permiso] = data[permiso];

                    nivel.opciones.data.forEach(opcion=>{
                        opcion[permiso] = data[permiso];
                    });

                    nivel.secciones.data.forEach(seccion=>{
                        seccion[permiso] = data[permiso];

                        seccion.opciones.data.forEach(opcion=>{
                            opcion[permiso] = data[permiso];
                        });
                    });
                });
            }else if(type=="nivel"){
                data.opciones[permiso] = data[permiso];
                data.opciones.data.forEach(opcion=>{
                    opcion[permiso] = data[permiso];
                });

                data.secciones.data.forEach(seccion=>{
                    seccion[permiso] = data[permiso];

                    seccion.opciones.data.forEach(opcion=>{
                        opcion[permiso] = data[permiso];
                    });
                });
            }else if(type=="seccion"){
                data.opciones.data.forEach(opcion=>{
                    opcion[permiso] = data[permiso];
                });
            }
        },
        getData:async function(){
            const formData = new FormData();
            formData.append("codigo",this.intConsecutivo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/getDatosIniciales",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrPermisos = objData.permisos;
            this.arrPerfiles = objData.perfiles;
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
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/getBuscar",{method:"POST",body:formData});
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
        getPermisos:async function(){
            const formData = new FormData();
            formData.append("codigo",this.intPerfil);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/getPermisos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrPermisos = objData;
        },
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                this.arrConsecutivos = objData.consecutivos;
                this.intConsecutivo = objData.data.id;
                this.strNombre = objData.data.nombre;
                this.strUsuario = objData.data.usuario;
                this.strImagenUrl= base_url+"/assets/img/"+objData.data.img;
                this.strDocumento = objData.data.documento;
                this.strCorreo = objData.data.correo;
                this.strContrasena = "";
                this.intPerfil = objData.data.id_rol;
                this.intEstado = objData.data.estado;
                this.arrPermisos = objData.permisos;
                this.arrPerfiles = objData.perfiles;
            }else{
                window.location.href=base_url+'/administracion/sistema/usuarios/ver/'+objData.consecutivo;
            }
        },
        view:function(id){
            window.location.href=base_url+'/administracion/sistema/usuarios/ver/'+id
        },
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/administracion/sistema/usuarios/ver/'+id;
        },
        delItem:function(id){
            const vueObj = this;
            Swal.fire({
                title:"¿Estás segur@ de eliminar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, eliminar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("codigo",id);
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/delDatos",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vueObj.getSearch(vueObj.intPagina,"buscar");
                    }
                }
            });
        },
        uploadImagen:function(e){
            this.strImagen = e.target.files[0];
            let type = this.strImagen.type;
            if(type != "image/png" && type != "image/jpg" && type != "image/jpeg" && type != "image/gif"){
                Swal.fire("Error","Solo se permite imágenes.","error");
            }else{
                let objectUrl = window.URL || window.webkitURL;
                let route = objectUrl.createObjectURL(this.strImagen);
                this.strImagenUrl = route;
            }
        },
	}
};
Vue.createApp(app).mount("#myapp");