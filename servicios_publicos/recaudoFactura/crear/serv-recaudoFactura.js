const URL = 'servicios_publicos/recaudoFactura/crear/serv-recaudoFactura.php';
import { filtroEnArrayDeObjetos } from './../../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        movimiento: 1,
        descuentoIntereses: false,
        showPorcentaje: false,
        porcentaje: '',
        medioPago: '',
        showBanco: false,
        consecutivo: '',
        factura: '',
        codUsuario: '',
        documento: '',
        tercero: '',
        valorFactura: 0,
        valorPago: 0,
        bancos: [],
        banco: '',
        valorIntereses: 0,
        concepto: '',

    },

    mounted: function(){

        this.datosIniciales();
    },

    methods: 
    {
        //Desglosar array
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        datosIniciales: async function() {
            
            await axios.post(URL+'?action=datosIniciales')
            .then((response) => {
                
                this.bancos = response.data.bancos;
                this.consecutivo = response.data.consecutivo;
            });
        },

        buscaFactura: async function() {

            this.descuentoIntereses = false;
            this.porcentaje = "";
            this.valorFactura = 0;
            this.valorPago = 0;

            var formData = new FormData();
            formData.append("factura", this.factura);

            await axios.post(URL+'?action=buscaFactura', formData)
            .then((response) => {
                
                if (response.data.error == true) {

                    Swal.fire({
                        icon: 'error',
                        title: 'Factura no disponible',
                        text: response.data.mensaje
                    })

                    this.factura = "";  
                }
                else {
                    this.codUsuario = response.data.codUsuario;
                    this.documento = response.data.documento;
                    this.tercero = response.data.nombre;
                    this.concepto = response.data.concepto;
                    this.valorFactura = response.data.valor;
                    this.valorPago = response.data.valor;
                    this.valorIntereses = response.data.valorIntereses;
                }
            });
        },

        cambioIntereses: function() {

            if (this.descuentoIntereses == true) {

                this.porcentaje = "";
                this.showPorcentaje = true;
            }
            else {
                this.porcentaje = "";
                this.showPorcentaje = false;
            }
        },

        calcularDescuento: function() {

            if (this.porcentaje != "") {
                
                var porcentaje = this.porcentaje / 100;
                var valorDescuento = this.valorIntereses * porcentaje; 
                var valorPago = this.factura - valorDescuento;
                valorPago = Math.ceil(valorPago / 100) * 100;
                this.valorPago = valorPago;
            }
            else {
                this.valorPago = this.valorFactura;    
            }
        },

        cambioBanco: function() {

            if (this.medioPago == 'banco') {
                this.showBanco = true;
                this.banco = "";
            }
            else{
                this.showBanco = false;
                this.banco = "";
            }
        },

        guardar: function() {

            const fecha = document.getElementById('fechaRecaudo').value;

            var formData = new FormData();
            formData.append("fecha", fecha);
            formData.append("factura", this.factura);
            formData.append("codUsuario", this.codUsuario);
            formData.append("documento", this.documento);
            formData.append("nombre", this.tercero);
            formData.append("valorFactura", this.valorFactura);
            formData.append("porcentaje", this.porcentaje);
            formData.append("valorPago", this.valorPago);
            formData.append("medioPago", this.medioPago);
            formData.append("banco", this.banco);
            formData.append("concepto", this.concepto);
        },

    },
});