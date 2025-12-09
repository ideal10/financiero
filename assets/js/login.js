var app = new Vue({ 
	el: '#myapp',
	data() {
		return {
            isLoading:false,
            strUsuario:"",
            strContrasena:"",
            errores:[],
		};
	},
	mounted(){

	},
	methods: {
        login:async function(){
            const formData = new FormData();
            formData.append("usuario",this.strUsuario);
            formData.append("contrasena",this.strContrasena);
            const response = await fetch(base_url+"/Auth/Login/loginUser",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                window.location.href=base_url+"/principal/inicio";
            }else{
                Swal.fire("Error",objData.msg,"error");
                this.errores = objData.errors;
            }
        }
	}
});