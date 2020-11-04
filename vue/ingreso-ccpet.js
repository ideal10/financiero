var app = new Vue({
    el: '#myapp',
    data:{
        nivel_2: [],
        nivel_3: [],
        nivel_4: [],
        nivel_5: [],
        nivel_6: [],
        nivel_7: [],
        nivel_8: [],
        nivel_9: [],
        nivel_10: [],
        search: {keyword: ''},
        noMember: false,
        mostrarNivel_3: false,
        mostrarNivel_4: false,
        mostrarNivel_5: false,
        mostrarNivel_6: false,
        mostrarNivel_7: false, 
        mostrarNivel_8: false,
        mostrarNivel_9: false,
        mostrarNivel_10: false,
        padreNivel_3: '',
        padreNivel_4: '',
        padreNivel_5: '',
        padreNivel_6: '',
        padreNivel_7: '',
        padreNivel_8: '',
        padreNivel_9: '',
        padreNivel_10: ''
    },
  
    mounted: function(){
        this.fetchMembers();
    },
  
    methods:{
        searchMonitor: function() {
            var keyword = app.toFormData(app.search);
            axios.post('vue/ingreso-ccpet.php?action=search', keyword)
                .then(function(response){
                    app.nivel_2 = response.data.codigos;
  
                    if(response.data.codigos == ''){
                        app.noMember = true;
                    }
                    else{
                        app.noMember = false;
                    }
                });
        },
  
        fetchMembers: function(){
            axios.post('vue/ingreso-ccpet.php')
                .then(function(response){
                    app.nivel_2 = response.data.codigos;
                });
        },
  
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        siguienteNivel3: function(codigo)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_3 == false;
            app.mostrarNivel_4 = false;
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_3 == '' || this.padreNivel_3 == codigo[1])
            {
                app.mostrarNivel_3 = !app.mostrarNivel_3;
            }
            console.log(app.mostrarNivel_3);
            //solo ingresa aqui cuando MostrarNivel_3 esta en true
            //pero cuando se oculta queda en false y por eso nunca entra
            if(app.mostrarNivel_3)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_3 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                    .then(function(response){
                        app.nivel_3 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_3 = false;
                        }
                        else{
                            app.mostrarNivel_3 = true;
                        }
                    });
            }
            
        },
        siguienteNivel4: function(codigo)
        {
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_4 = false;
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_4 == '' || this.padreNivel_4 == codigo[1])
            {
                app.mostrarNivel_4 = !app.mostrarNivel_4;
            }
            
            if(app.mostrarNivel_4)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_4 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                    .then(function(response){
                        app.nivel_4 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_4 = false;
                        }
                        else{
                            app.mostrarNivel_4 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel5: function(codigo)
        {
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_5 == '' || this.padreNivel_5 == codigo[1])
            {
                app.mostrarNivel_5 = !app.mostrarNivel_5;
            }
            
            if(app.mostrarNivel_5)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_5 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                    .then(function(response){
                        app.nivel_5 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_5 = false;
                        }
                        else{
                            app.mostrarNivel_5 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel6: function(codigo)
        {
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_6 == '' || this.padreNivel_6 == codigo[1])
            {
                app.mostrarNivel_6 = !app.mostrarNivel_6;
            }
            
            if(app.mostrarNivel_6)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_6 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                    .then(function(response){
                        app.nivel_6 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_6 = false;
                        }
                        else{
                            app.mostrarNivel_6 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel7: function(codigo)
        {
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_7 == '' || this.padreNivel_7 == codigo[1])
            {
                app.mostrarNivel_7 = !app.mostrarNivel_7;
            }
                
            if(app.mostrarNivel_7)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_7 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_7)
                    .then(function(response){
                        app.nivel_7 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_7 = false;
                        }
                        else{
                            app.mostrarNivel_7 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel8: function(codigo)
        {
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_8 == '' || this.padreNivel_8 == codigo[1])
            {
                app.mostrarNivel_8 = !app.mostrarNivel_8;
            }
            
            if(app.mostrarNivel_8)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_8 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_8)
                    .then(function(response){
                        app.nivel_8 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_8 = false;
                        }
                        else{
                            app.mostrarNivel_8 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel9: function(codigo)
        {
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            if(this.padreNivel_9 == '' || this.padreNivel_9 == codigo[1])
            {
                app.mostrarNivel_9 = !app.mostrarNivel_9;
            }
            
            if(app.mostrarNivel_9)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_9 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_9)
                    .then(function(response){
                        app.nivel_9 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_9 = false;
                        }
                        else{
                            app.mostrarNivel_9 = true;
                            
                        }
                    });
            }
            
        },
        siguienteNivel10: function(codigo)
        {
            app.nivel_10 = [];
            if(this.padreNivel_10 == '' || this.padreNivel_10 == codigo[1])
            {
                app.mostrarNivel_10 = !app.mostrarNivel_10;
            }
            
            if(app.mostrarNivel_10)
            {
                app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.padreNivel_10 = codigo[1];
                axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_10)
                    .then(function(response){
                        app.nivel_10 = response.data.codigos;
                        if(response.data.codigos == ''){
                            app.mostrarNivel_10 = false;
                        }
                        else{
                            app.mostrarNivel_10 = true;
                            
                        }
                    });
            }
            
        },
    }
});