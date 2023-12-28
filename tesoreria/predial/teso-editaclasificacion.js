
const URL = 'tesoreria/predial/teso-editaclasificacion.php';

const app = Vue.createApp({
    data() {
      return {
        consecutivo: 0,
        nomClasificacion: '',
        loading: false,
        
      }
    },

    mounted() {
		  this.loading = false;
          this.valoresIniciales();
	  },

    computed: {
      
    },

    methods: {
        
        getParametros(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        async valoresIniciales() {

            this.loading = true;

            this.consecutivo = this.getParametros('clasificacion');
            
            let formData = new FormData();
            formData.append("consecutivo", this.consecutivo);
            
            await axios.post(URL, formData)
            .then((response) => {
                
                this.nomClasificacion = response.data.nomClasificacion;
                
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
            });     
        },

        //metodos par aeste archivo
        guardarClasificador(){
            if(this.nomClasificacion != ''){

                Swal.fire({
                    title: 'Esta seguro de guardar?',
                    text: "Guardar clasificacion predial en la base de datos, confirmar campos!",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Si, guardar!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        var formData = new FormData();

                        formData.append("consecutivo", this.consecutivo);
                        formData.append("nomClasificacion", this.nomClasificacion);
                    
                        axios.post(URL + '?action=guardarClasificador', formData)
                        .then((response) => {
                            
                            if(response.data.insertaBien){
                                Swal.fire({
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'El clasificador se guard&oacute; con Exito',
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then((response) => {
                                        //this.redireccionar();
                                    });
                            }else{
                            
                                Swal.fire(
                                    'Error!',
                                    'No se pudo guardar.',
                                    'error'
                                );
                            }
                            
                        });
                        
                    }
                });
            }else{
                Swal.fire(
                    'Falta informaci&oacute;n para guardar clasificaci&oacute;n.',
                    'Verifique que todos los campos esten diligenciados.',
                    'warning'
                );
            }
        },

        /* redireccionar(){
            
            datos = "vigenciaCla=" + this.vigencia;

            location.href="teso-editaclasificacionpredial.php?" + datos;

        }, */

        toFormData(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    }
})

app.mount('#myapp')