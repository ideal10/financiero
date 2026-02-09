const URL = 'activos_fijos/depreciacion/crear/acti-creaDepreciacion.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            consecutivo: 0,
            fecha: '',
            mes: '',
            activos: [],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const response = await axios.post(URL, {
                action: "getData",
            });
            const objData = await response.data;

            this.consecutivo = objData;
        },

        searchActivos: async function() {

            if (this.fecha != "" &&  this.mes) {
                this.isLoading = true;
                const response = await axios.post(URL, {
                    action: "searchActives",
                    fechaDepreciar: this.mes,
                });
                const objData = await response.data;
                this.isLoading = false;
                
                if (objData.status == true) {
                    this.activos = objData.activos;
                }
                else {
                    this.activos = [];
                    Swal.fire("Error",objData.msg,"error");
                }
            }
            else {
                Swal.fire("Error","Todos los campos con * son obligatorios","error");    
            }
        },

        calculaValores: async function() {
            if (this.activos.length > 0) {
                this.isLoading = true;
                try {
                    const response = await axios.post(URL, {
                        action: "calculaValores",
                        activos: this.activos,
                    });
                    const objData = await response.data;
                    if (objData.status == true) {
                        this.activos.forEach(activo => {
                            
                            let values;

                            values = objData.data.filter(function(e){
                                return e.placa == activo.placa}
                            )[0];

                            activo.valorADepreciar = values.valorADepreciar;
                            activo.valorDepreciarMensual = values.valorDepreciarMensual;
                        });
                    }
                } catch (error) {
                    this.isLoading = false;
                    Swal.fire("info", "Error al calcular valores de depreciacion", "info");
                    console.error("Error al calcular valores de depreciacion:", error);
                } finally {
                    this.isLoading = false;
                }
            }
            else {
                Swal.fire("Error","Primero debe buscar los activos","error");
            }
        },

        save: async function() {

            if (this.activos.length > 0) {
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
                    if(result.isConfirmed) {
                        app.isLoading = true;
                        const response = await axios.post(URL, {
                            action: "save",
                            activos: app.activos,
                            fechaDocumento: app.fecha,
                            fechaDepreciacion: app.mes,
                            consecutivo: app.consecutivo
                        });
                        const objData = await response.data;
                        app.isLoading = false;

                        if (objData.status == true) {
                            Swal.fire("Guardado","Depreciacion realizada con exito","success");
                            setTimeout(function(){
                                location.reload();
                            },2500);
                        }
                        else {
                            Swal.fire("Error",objData.msg,"warning");
                        }
                    }
                });
            }
            else {
                Swal.fire("Error","Primero debe buscar los activos y calcular los valores","error");
            }
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
            
        },
    },
    computed:{

    }
})
