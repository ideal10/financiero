const URL ='gestion_humana/parametros_nomina_config/crear/hum-parametrosNominaConfig.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            arrPago:[],
            arrParafiscales:[],
            arrTerceros:[],
            arrTercerosCopy:[],
            selectSueldo:0,
            selectAlimentacion:0,
            selectTransporte:0,
            selectCaja:0,
            selectIcbf:0,
            selectSena:0,
            selectInstituto:0,
            selectEsap:0,
            selectArl:0,
            selectSaludEmpleador:0,
            selectSaludEmpleado:0,
            selectPensionEmpleado:0,
            selectPensionEmpleador:0,
            selectCesantias:0,
            selectInteresesCesantias:0,
            txtResultados:0,
            txtBuscar:"",
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrPago = objData.variables_pago;
            this.arrParafiscales = objData.variables_parafiscales;
            this.arrTerceros = objData.terceros;
            this.arrTercerosCopy = objData.terceros;
            this.txtResultados = this.arrTerceros.length;
            this.isLoading = false;
        },
        search:function(){
            let search = this.txtBuscar.toLowerCase();
            this.arrTercerosCopy = [...this.arrTerceros.filter(e=>e.nombre.toLowerCase().includes(search)
                || e.documento.toLowerCase().includes(search))];
            this.txtResultados = this.arrTercerosCopy.length;
        },
        save: function(){
            if(this.txtNombre ==""){
                Swal.fire("Error","Todos los campos con (*) son obligatorios","error");
                return false;
            }
            const vueContext = this;
            const data = {}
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
                    formData.append("action","save");
                    formData.append("data",JSON.stringify(data));
                    vueContext.isLoading = true;
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        setTimeout(function(){
                            window.location.reload();
                        },2000);
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                    vueContext.isLoading = false;
                }
            });
        },
    },
    computed:{

    }
})
