var app = new Vue({
    el: '#myapp',
    data:{
        search: {keyword: ''},
        noMember: false,
        results_sectores: [],
        results_cuentas: [],
        results_cuentasectores: [],
        show_table_search: false,
        show_resultados_sectores: true,
        show_resultados_cuenta: true,
        show_resultados_cuentasectores: true,
        item_selected: false,
    },
  
    mounted: function(){
        this.getData();
    },
  
    methods:{
        ChosenSector: function(codigo_sector){
            app.item_selected = true
            console.log("Codigo del sector es: " + codigo_sector[1]);
        },

        ChosenCuenta: function(id_cuenta){
            app.item_selected = true
            console.log("Codigo del sector es: " + id_cuenta[0]);
        },


        searchMonitor: function() {
            var keyword = app.toFormData(app.search);
            axios.post('vue/ccp-cuentasectores.php?action=search', keyword)
                .then(function(response){
                    
                    app.results_sectores = response.data.codigos;
                    if(response.data.codigos == ''){
                        app.noMember = true;
                        app.show_resultados_sectores = false;
                    }
                    else{
                        app.noMember = false;
                        app.show_resultados_sectores = true;
                    }
                    
                });
        },
  
        getData: function(){
            axios.post('vue/ccp-cuentasectores.php?mostrar_sectores=sectores')
                .then(function(response){
                    app.results_sectores = response.data.sectores;
                });
            axios.post('vue/ccp-cuentasectores.php?mostrar_cuentas=cuentas')
                .then(function(response){
                    app.results_cuentas = response.data.cuentas;
                });
            axios.post('vue/ccp-cuentasectores.php?mostrar_cuentasectores=cuentasectores')
                .then(function(response){
                    app.results_cuentasectores = response.data.cuenta_sectores;
                });
        },
  
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },
    }
});