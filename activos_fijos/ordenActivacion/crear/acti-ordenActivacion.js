var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        movimiento: 1,
        tabgroup1: 1,
        valor: "",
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

        formatearNumero: function() {

            var valor = this.valor;
            const formateado = valor.toLocaleString("en");
            console.log(formateado);
        },

        traeParametros: function(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        datosIniciales: function() {
            
        },
    }
});