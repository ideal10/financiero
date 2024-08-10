const URL ='servicios_publicos/acuerdoPago/crear/serv-crearAcuerdoPago.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            codAcuerdo: 0,
            fechaAcuerdo: '',
            numFactura: '',
            valorFactura: 0,
            descuentoIntereses: false,
            porcentajeDescuento: 0,
            valorAbono: 0.0,
            valorAcuerdo: 0,
            numeroCuotas: 0,
            valorCuota: 0,
            medioPago: '',
            bancos: [],
            banco: '',
            dataUsu: [],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        getData: async function(){
            await axios.post(URL+'?action=getData').then((response) => {
                this.bancos = response.data.bancos;
                this.codAcuerdo = response.data.consecutivo;
            });
        },

        searchDataFactura: async function() {
            if (this.numFactura != "") {
                this.valorFactura = "";
                const formData = new FormData();
                formData.append("numFactura",this.numFactura);
                await axios.post(URL+'?action=dataFactura', formData).then((response) => {
                    if (response.data.error == false) {
                        this.dataUsu = response.data.dataUsuario;
                        this.valorFactura = this.dataUsu.valorFactura;
                    }
                    else {
                        let msgError = response.data.msgError;
                        Swal.fire("Error",msgError,"error");        
                    }
                });
            }
            else {
                Swal.fire("Error","Debes colocar un número de factura","error");
            }
        },

        calculateValorAcuerdo: function() {

            this.valorAcuerdo = 0;

            if (this.valorAbono > 0 && this.numFactura != "" && this.valorFactura > 0) {

                if (this.valorAbono < this.valorFactura) {

                    this.valorAcuerdo = this.valorFactura - this.valorAbono;
                }
                else {
                    Swal.fire("Error","El valor de abono no puede ser mayor o igual al valor de factura","error");
                }
            }
            else {
                Swal.fire("Error","El valor de abono debe ser mayor a cero","error");
            }
        },

        calculateValueCuota: function() {

            if (this.valorAcuerdo > 0 && this.numeroCuotas > 0) {

                let valorCuotaConDecimales;
                valorCuotaConDecimales = this.valorAcuerdo / this.numeroCuotas;
                this.valorCuota = Number(valorCuotaConDecimales.toFixed(2));
            }
            else {
                Swal.fire("Error","El número de cuotas debe ser mayor a cero","error");
            }
        },

        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },
    },
    computed:{

    }
})
