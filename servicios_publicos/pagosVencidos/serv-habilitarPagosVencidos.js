const URL = 'servicios_publicos/pagosVencidos/serv-habilitarPagosVencidos.php';
import { filtroEnArrayDeObjetos } from './../../funciones.js';

var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false, 
        facturaVencida: '',
        facturaDeuda: '',
        facturaRecalcular: '',
        facturaPendiente: '',
        facturaAnular: '',
    },

    mounted: function(){

        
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

        //Funcion que habilita facturada vencida solo que sea al corte anterior al actual y revisa que no tenga pagos
        habilitarFactura: function() {

            if (this.facturaVencida != "") {

                axios.post(URL+'?action=habilitar&id='+this.facturaVencida).then((response) => {
                    switch (response.data.status) {
                        case "100":
                            Swal.fire("Habilitar exitoso", "La factura numero " + this.facturaVencida + " ha sido habilitado con exito", "success");    
                            this.facturaVencida = "";
                        break;
                    
                        case "101":
                            Swal.fire("Error", "El usuario de la factura ya tiene más de dos facturas pendientes de pago!", "warning");    
                        break;

                        case "102":
                            Swal.fire("Error", "La factura numero " + this.facturaVencida + " no se encuentra vencida", "warning");    
                        break;

                        case "103":
                            Swal.fire("Error", "La factura numero " + this.facturaVencida + " se le encuentran pago registrado", "warning");    
                        break;

                        case "104":
                            Swal.fire("Error", "La factura numero " + this.facturaVencida + " se le encuentran acuerdo de pago registrado", "warning");    
                        break;

                        default:
                            Swal.fire("Error", "La factura numero" + this.facturaVencida + " no se pudo habilitar", "warning");    
                        break;
                    }
                });
            }
        },

        //funcion que borra deuda de factura comprobando si tiene pago la factura anterior
        eliminarDeuda: function(){

            if (this.facturaDeuda != "") {
                axios.post(URL+'?action=eliminar&id='+this.facturaDeuda).then((response) => {
                    switch (response.data.status) {
                        case "100":
                            Swal.fire("Quitar deuda", "La factura numero " + this.facturaDeuda + " se le ha quitado la deuda", "success");    
                            this.facturaDeuda = "";
                        break;

                        case "101":
                            Swal.fire("Error", "La factura numero " + this.facturaDeuda + " debe estar pendiente de pago o vencida para eliminar su deuda e intereses", "warning");    
                        break;

                        case "102":
                            Swal.fire("Error", "La factura numero " + this.facturaDeuda + " tiene un pago pendiente en el periodo anterior, registra primero el pago y luego si quita la deuda", "warning");    
                        break;

                        case "103":
                            Swal.fire("Error", "La factura numero " + this.facturaDeuda + " se encuentran pagos registrado a esta factura", "warning");   
                        break;

                        case "104":
                            Swal.fire("Error", "La factura numero " + this.facturaDeuda + " se encuentran acuerdos de pago registrado a esta factura", "warning");   
                        break;
                    
                        default:
                            break;
                    }
                });
            }
        },

        recalcularDeuda() {
            if (this.facturaRecalcular == "") {
                return false;
            }

            axios.post(URL+'?action=recalcular&id='+this.facturaRecalcular).then((response) => {
                switch (response.data.status) {
                    case "100":
                        Swal.fire("Recalcular", "La factura numero " + this.facturaRecalcular + " se ha recalculado la deuda e intereses", "success");    
                        this.facturaDeuda = "";
                    break;

                    case "101":
                        Swal.fire("Error", "La factura actual debe estar vencida o pendiente de pago para recalcular", "warning");    
                    break;

                    case "102":
                        Swal.fire("Error", "La factura anterior debe estar vencida para recalcular", "warning");    
                    break;
                
                    default:
                        break;
                }
            });
        },

        vencerFactura() {
            if (this.facturaPendiente == "") {
                return false;
            }

            axios.post(URL+'?action=vencer_factura&id='+this.facturaPendiente).then((response) => {
                switch (response.data.status) {
                    case "100":
                        Swal.fire("Proceso exitoso", "La factura numero " + this.facturaPendiente + " se ha cambiado su estado a vencida", "success");    
                        this.facturaVencida = "";
                    break;
                
                    case "101":
                        Swal.fire("Error", "La factura numero " + this.facturaPendiente + " no se encuentra pendiente de pago", "warning");    
                    break;

                    default:
                        Swal.fire("Error", "La factura numero" + this.facturaPendiente + " no se pudo habilitar", "warning");    
                    break;
                }
            });
        },

        anularFactura() {
            if (this.facturaAnular == "") {
                return false;
            }

            axios.post(URL+'?action=anular_factura&id='+this.facturaAnular).then((response) => {
                switch (response.data.status) {
                    case "100":
                        Swal.fire("Proceso exitoso", "La factura numero " + this.facturaPendiente + " se ha cambiado su estado a anulada", "success");    
                        this.facturaVencida = "";
                    break;
                
                    case "101":
                        Swal.fire("Error", "La factura numero " + this.facturaPendiente + " no se encuentra pendiente de pago", "warning");    
                    break;

                    case "102":
                        Swal.fire("Error", "El periodo de la factura no se encuentra activo", "warning");    
                    break;

                    case "103":
                        Swal.fire("Error", "La factura numero " + this.facturaPendiente + " actualmente tiene una deuda pendiente, no se puede anular esta factura", "warning");    
                    break;

                    default:
                        Swal.fire("Error", "La factura numero" + this.facturaPendiente + " no se pudo anular", "warning");    
                    break;
                }
            });
        },
    },
});