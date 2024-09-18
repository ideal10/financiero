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
            ac: [],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            const formData = new FormData();
            formData.append("action","getData");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();

            this.consecutivo = objData;
        },

        searchActivos: async function() {

            if (this.fecha != "" &&  this.mes) {
                const formData = new FormData();
                formData.append("action","searchActives");
                formData.append("fechaDepreciar", this.mes);
                this.isLoading = true;
                const response = await fetch(URL,{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;
                
                if (objData.status == true) {
                    this.activos = objData.activos;
                }
                else {
                    Swal.fire("Error",objData.msg,"error");
                }
            }
            else {
                Swal.fire("Error","Todos los campos con * son obligatorios","error");    
            }
        },

        calculaValores: async function() {
            if (this.activos.length > 0) {
                const formData = new FormData();
                formData.append("action","calculaValores");
                formData.append("activos", JSON.stringify(this.activos));
                this.isLoading = true;
                const response = await fetch(URL,{method:"POST",body:formData});
                const objData = await response.json();

                if (objData.status == true) {
                    this.activos.forEach(activo => {
                        
                        let values;

                        values = objData.data.filter(function(e){
                            return e.placa == activo.placa}
                        )[0];

                        activo.valorADepreciar = values.valorADepreciar;
                        activo.valorDepreciarMensual = values.valorDepreciarMensual;
                    });
                    this.isLoading = false;
                }
            }
            else {
                Swal.fire("Error","Primero debe buscar los activos","error");
            }
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
            
        },
    },
    computed:{

    }
})
