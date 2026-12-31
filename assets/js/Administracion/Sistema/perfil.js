import Button from "../../Components/button.js";
const app = {
	components:{
		"app-button":Button
	},
	data() {
		return {
			//Otros
            isLoading:false,

			//Variables
            strNombre:"",
            strUsuario:"",
            strCorreo:"",
            strDocumento:"",
            strContrasena:"",
            errores:[],
            arrPerfil:[],
            strImagen:"",
			strImagenUrl:base_url+"/assets/img/usuario_defecto.png",
		};
	},
	mounted(){
        this.getPerfil();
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
                    formData.append("contrasena",vueObj.strContrasena);
                    if(vueObj.strImagen){
                        formData.append("imagen",vueObj.strImagen);
                    }
                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Administracion/Sistema/Usuarios/updatePerfil",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        vueObj.errores = [];
                        vueObj.strContrasena = "";
                        vueObj.strImagen = "";
                        vueObj.getPerfil();
                    }else{
                        vueObj.errores = objData.errores;
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getPerfil:async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/administracion/sistema/Usuarios/getPerfil");
            const objData = await response.json();
            this.isLoading = false;

            this.strNombre = objData.nombre;
            this.strUsuario = objData.usuario;
            this.strImagenUrl= objData.url;
            this.strDocumento = objData.documento;
            this.strCorreo = objData.correo;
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