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
            valorFacturaAcuerdo: 0,
            valorIntereses: 0,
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
            tipoMov: '101',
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
                this.dataUsu = [];
                this.valorFactura = this.valorFacturaAcuerdo = this.valorAbono = this.valorAcuerdo = this.numeroCuotas = this.valorCuota = 0;
                this.descuentoIntereses = false;
                this.porcentajeDescuento = 0;
                const formData = new FormData();
                formData.append("numFactura",this.numFactura);
                await axios.post(URL+'?action=dataFactura', formData).then((response) => {
                    if (response.data.error == false) {
                        this.dataUsu = response.data.dataUsuario;
                        this.valorFactura = this.dataUsu.valorFactura;
                        this.valorFacturaAcuerdo = this.dataUsu.valorFacturaAcuerdo;
                        this.valorIntereses = this.dataUsu.valorIntereses;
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

        changeStateDiscount: function() {
            this.valorCuota = this.numeroCuotas = this.valorAcuerdo = this.valorAbono = 0;
            this.valorFacturaAcuerdo = this.valorFactura;
        },

        calculateDiscount: function() {

            if (this.porcentajeDescuento > 0) {
                let porcentaje, valorDescuento, valorPago;
                this.valorAbono = this.valorAcuerdo = this.numeroCuotas = this.valorCuota = 0;

                porcentaje = this.porcentajeDescuento / 100;
                valorDescuento = this.valorIntereses * porcentaje; 
                valorPago = this.valorFactura - valorDescuento;
                valorPago = Math.ceil(valorPago / 100) * 100;
                this.valorFacturaAcuerdo = valorPago;
            }
            else {
                this.valorFacturaAcuerdo = this.valorFactura;    
                this.valorAbono = this.valorAcuerdo = this.numeroCuotas = this.valorCuota = 0;
            }
        },

        calculateValorAcuerdo: function() {

            this.valorAcuerdo = 0;

            if (this.valorAbono > 0 && this.numFactura != "" && this.valorFacturaAcuerdo > 0) {

                if (this.valorAbono < this.valorFacturaAcuerdo) {

                    this.valorAcuerdo = this.numeroCuotas = this.valorCuota = 0;
                    this.valorAcuerdo = this.valorFacturaAcuerdo - this.valorAbono;
                    this.valorAcuerdo = Number(this.valorAcuerdo.toFixed(2));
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

        save: async function() {
            
            if (this.tipoMov == '101') {
                //validaciones de guardado
                if (this.fechaAcuerdo != "" && this.numFactura && this.valorFactura > 0 && this.valorFacturaAcuerdo > 0 && this.valorAbono > 0 && this.valorAcuerdo > 0 && this.numeroCuotas > 0 && this.valorCuota && this.medioPago != "") {
                    
                    let validMethod = false;
                    if (this.medioPago == "banco") {
                        if (this.banco == "") {
                            validMethod == true;
                        }
                    }
    
                    if (validMethod == false) {
                            const formData = new FormData();
                            formData.append("fecha",this.fechaAcuerdo);
                            formData.append("numFactura",this.numFactura);
                            formData.append("codUsuario",this.dataUsu.codUsuario);
                            formData.append("documento",this.dataUsu.documento);
                            formData.append("name",this.dataUsu.name);
                            formData.append("valorFactura",this.valorFactura);
                            formData.append("descuentoIntereses",this.descuentoIntereses);
                            formData.append("porcentajeDescuento",this.porcentajeDescuento);
                            formData.append("valorFacturaAcuerdo",this.valorFacturaAcuerdo);
                            formData.append("valorAbono",this.valorAbono);
                            formData.append("valorAcuerdo",this.valorAcuerdo);
                            formData.append("numeroCuotas",this.numeroCuotas);
                            formData.append("valorCuota",this.valorCuota);
                            formData.append("medioPago",this.medioPago);
                            formData.append("banco",this.banco);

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
                                await axios.post(URL+'?action=save', formData).then((response) => {
                                    console.log(response.data);
                                    if (response.data.error == false) {
                                        Swal.fire("Guardado","Acuerdo de pago creado","success");
                                        // location.reload();
                                        setTimeout(function(){
                                            location.reload();
                                            // window.location.href='teso-abonosPredialEditar.php?id='+objData.consecutivo;
                                        },1500);
                                    }
                                    else {
                                        let msgError = response.data.msgError;
                                        Swal.fire("Error",msgError,"error");        
                                    }
                                });
                            }
                        });
                    }
                    else {
                        Swal.fire("Error","Todos los campos con * son obligatorios","error");    
                    }
                }
                else {
                    Swal.fire("Error","Todos los campos con * son obligatorios","error");
                }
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
