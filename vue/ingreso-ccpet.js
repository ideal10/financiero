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
        result_search: [],
        show_table_search: false,
        show_resultados: true,
        codigo_tipo_c: '',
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
        padreNivel_10: '',
        codigo_n2: [],
        codigo_n3: [],
        codigo_n4: [],
        codigo_n5: [],
        codigo_n6: [],
        codigo_n7: [],
        codigo_n8: [],
        codigo_n9: [],
        codigo_n10: [],

        
    },
  
    mounted: function(){
        this.fetchMembers();
    },
  
    methods:{
        searchMonitor: function() {
            app.mostrarNivel_3 = false;
            app.mostrarNivel_4 = false;
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.nivel_3 = '';
            app.nivel_4 = '';
            app.nivel_5 = '';
            app.nivel_6 = '';
            app.nivel_7 = '';
            app.nivel_8 = '';
            app.nivel_9 = '';
            app.nivel_10 = '';   
            app.padreNivel_3 = ''

            var keyword = app.toFormData(app.search);
            axios.post('vue/ingreso-ccpet.php?action=search', keyword)
                .then(function(response){
                    
                    app.result_search = response.data.codigos;
                    
                    if(response.data.codigos == ''){
                        app.noMember = true;
                        app.show_resultados = false;
                        app.show_table_search = true;
                    }
                    else{
                        app.noMember = false;
                        app.show_resultados = true;
                        app.show_table_search = true;
                    }
                    
                });
            // Enviar el scroll al final cuando ya esta definido
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            app.search.keyword = '';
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

        show_levels: function(codigo){

            if(codigo[4] == '10'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = true;
                app.mostrarNivel_7 = true;
                app.mostrarNivel_8 = true;
                app.mostrarNivel_9 = true;
                app.mostrarNivel_10 = true;
                codigo_n10 = codigo[1];
                codigo_n9 = codigo_n10.slice(0,-3);
                codigo_n8 = codigo_n9.slice(0,-3);
                codigo_n7 = codigo_n8.slice(0,-3);
                codigo_n6 = codigo_n7.slice(0,-3);
                codigo_n5 = codigo_n6.slice(0,-3);
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel10(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7, codigo_n8, codigo_n9);

            }else if(codigo[4] == '9'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = true;
                app.mostrarNivel_7 = true;
                app.mostrarNivel_8 = true;
                app.mostrarNivel_9 = true;
                app.mostrarNivel_10 = false;
                codigo_n9 = codigo[1];
                codigo_n8 = codigo_n9.slice(0,-3);
                codigo_n7 = codigo_n8.slice(0,-3);
                codigo_n6 = codigo_n7.slice(0,-3);
                codigo_n5 = codigo_n6.slice(0,-3);
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel9(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7, codigo_n8);

            }else if(codigo[4] == '8'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = true;
                app.mostrarNivel_7 = true;
                app.mostrarNivel_8 = true;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n8 = codigo[1];
                codigo_n7 = codigo_n8.slice(0,-3);
                codigo_n6 = codigo_n7.slice(0,-3);
                codigo_n5 = codigo_n6.slice(0,-3);
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel8(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7);

            }else if(codigo[4] == '7'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = true;
                app.mostrarNivel_7 = true;
                app.mostrarNivel_8 = false;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n7 = codigo[1];
                codigo_n6 = codigo_n7.slice(0,-3);
                codigo_n5 = codigo_n6.slice(0,-3);
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel7(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6);

            }else if(codigo[4] == '6'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = true;
                app.mostrarNivel_7 = false;
                app.mostrarNivel_8 = false;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n6 = codigo[1];
                codigo_n5 = codigo_n6.slice(0,-3);
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel6(codigo_n2, codigo_n3, codigo_n4, codigo_n5);

            }else if(codigo[4] == '5'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = true;
                app.mostrarNivel_6 = false;
                app.mostrarNivel_7 = false;
                app.mostrarNivel_8 = false;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n5 = codigo[1];
                codigo_n4 = codigo_n5.slice(0,-4);
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel5(codigo_n2, codigo_n3, codigo_n4);

            }else if(codigo[4] == '4'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = true;
                app.mostrarNivel_5 = false;
                app.mostrarNivel_6 = false;
                app.mostrarNivel_7 = false;
                app.mostrarNivel_8 = false;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n4 = codigo[1];
                codigo_n3 = codigo_n4.slice(0,-3);
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel4(codigo_n2, codigo_n3);

            }else if(codigo[4] == '3'){
                app.mostrarNivel_3 = true;
                app.mostrarNivel_4 = false;
                app.mostrarNivel_5 = false;
                app.mostrarNivel_6 = false;
                app.mostrarNivel_7 = false;
                app.mostrarNivel_8 = false;
                app.mostrarNivel_9 = false;
                app.mostrarNivel_10 = false;
                codigo_n3 = codigo[1];
                codigo_n2 = codigo_n3.slice(0,-3);
                this.searchHastaNivel3(codigo_n2);
            }
            else{
                console.log(" Este item es de otro nivel! el nivel es " + codigo[4])
            }
            setTimeout(() => {
                const start_page = document.getElementById("start_page").scrollIntoView({behavior: 'smooth'});  
            }, 50);

        },

        searchHastaNivel10: function(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7, codigo_n8, codigo_n9)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];                  
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });

            this.padreNivel_6 = codigo_n5;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                .then(function(response){
                    app.nivel_6 = response.data.codigos;
                });

            this.padreNivel_7 = codigo_n6;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_7)
                .then(function(response){
                    app.nivel_7 = response.data.codigos;
                });
            
            this.padreNivel_8 = codigo_n7;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_8)
                .then(function(response){
                    app.nivel_8 = response.data.codigos;
                });
            
            this.padreNivel_9 = codigo_n8;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_9)
                .then(function(response){
                    app.nivel_9 = response.data.codigos;
                });

            this.padreNivel_10 = codigo_n9;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_10)
                .then(function(response){
                    app.nivel_10 = response.data.codigos;
                });
        },
        searchHastaNivel9: function(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7, codigo_n8)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];                 
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });

            this.padreNivel_6 = codigo_n5;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                .then(function(response){
                    app.nivel_6 = response.data.codigos;
                });

            this.padreNivel_7 = codigo_n6;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_7)
                .then(function(response){
                    app.nivel_7 = response.data.codigos;
                });
            
            this.padreNivel_8 = codigo_n7;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_8)
                .then(function(response){
                    app.nivel_8 = response.data.codigos;
                });
            
            this.padreNivel_9 = codigo_n8;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_9)
                .then(function(response){
                    app.nivel_9 = response.data.codigos;
                });
        },
        searchHastaNivel8: function(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6, codigo_n7)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });

            this.padreNivel_6 = codigo_n5;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                .then(function(response){
                    app.nivel_6 = response.data.codigos;
                });

            this.padreNivel_7 = codigo_n6;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_7)
                .then(function(response){
                    app.nivel_7 = response.data.codigos;
                });
            
            this.padreNivel_8 = codigo_n7;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_8)
                .then(function(response){
                    app.nivel_8 = response.data.codigos;
                });
        },
        searchHastaNivel7: function(codigo_n2, codigo_n3, codigo_n4, codigo_n5, codigo_n6)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            app.nivel_7 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });

            this.padreNivel_6 = codigo_n5;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                .then(function(response){
                    app.nivel_6 = response.data.codigos;
                });

            this.padreNivel_7 = codigo_n6;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_7)
                .then(function(response){
                    app.nivel_7 = response.data.codigos;
                });
        },
        searchHastaNivel6: function(codigo_n2, codigo_n3, codigo_n4, codigo_n5)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            app.nivel_6 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });

            this.padreNivel_6 = codigo_n5;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_6)
                .then(function(response){
                    app.nivel_6 = response.data.codigos;
                });
        },
        searchHastaNivel5: function(codigo_n2, codigo_n3, codigo_n4)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            app.nivel_5 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
            
            this.padreNivel_5 = codigo_n4;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_5)
                .then(function(response){
                    app.nivel_5 = response.data.codigos;
                });
        },
        searchHastaNivel4: function(codigo_n2, codigo_n3)
        {
            app.nivel_3 = [];
            app.nivel_4 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });

            this.padreNivel_4 = codigo_n3;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_4)
                .then(function(response){
                    app.nivel_4 = response.data.codigos;
                });
        },
        searchHastaNivel3: function(codigo_n2)
        {
            app.nivel_3 = [];
            this.padreNivel_3 = codigo_n2;
            axios.post('vue/ingreso-ccpet.php?codigo='+this.padreNivel_3)
                .then(function(response){
                    app.nivel_3 = response.data.codigos;
                });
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
            app.mostrarNivel_4 = false;
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
                  
            if(this.padreNivel_3 == '' || this.padreNivel_3 == codigo[1] || !app.mostrarNivel_3)
            {
                app.mostrarNivel_3 = !app.mostrarNivel_3;
            }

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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});  
            }, 50);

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
            app.mostrarNivel_5 = false;
            app.mostrarNivel_6 = false;
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
            if(this.padreNivel_4 == '' || this.padreNivel_4 == codigo[1] || !app.mostrarNivel_4)
            {
                app.mostrarNivel_4 = !app.mostrarNivel_4;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_4 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel5: function(codigo)
        {
            app.nivel_5 = [];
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
            app.show_table_search = false;
            if(this.padreNivel_5 == '' || this.padreNivel_5 == codigo[1] || !app.mostrarNivel_5)
            {
                app.mostrarNivel_5 = !app.mostrarNivel_5;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_5 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel6: function(codigo)
        {
            app.nivel_6 = [];
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_7 = false;
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
            if(this.padreNivel_6 == '' || this.padreNivel_6 == codigo[1] || !app.mostrarNivel_6)
            {
                app.mostrarNivel_6 = !app.mostrarNivel_6;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_6 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel7: function(codigo)
        {
            app.nivel_7 = [];
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_8 = false;
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
            if(this.padreNivel_7 == '' || this.padreNivel_7 == codigo[1] || !app.mostrarNivel_7)
            {
                app.mostrarNivel_7 = !app.mostrarNivel_7;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_7 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel8: function(codigo)
        {
            app.nivel_8 = [];
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_9 = false;
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
            if(this.padreNivel_8 == '' || this.padreNivel_8 == codigo[1] || !app.mostrarNivel_8)
            {
                app.mostrarNivel_8 = !app.mostrarNivel_8;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_8 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel9: function(codigo)
        {
            app.nivel_9 = [];
            app.nivel_10 = [];
            app.mostrarNivel_10 = false;
            app.show_table_search = false;
            if(this.padreNivel_9 == '' || this.padreNivel_9 == codigo[1] || !app.mostrarNivel_9)
            {
                app.mostrarNivel_9 = !app.mostrarNivel_9;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_9 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
        siguienteNivel10: function(codigo)
        {
            app.nivel_10 = [];
            app.show_table_search = false;
            if(this.padreNivel_10 == '' || this.padreNivel_10 == codigo[1] || !app.mostrarNivel_10)
            {
                app.mostrarNivel_10 = !app.mostrarNivel_10;
            }
            if(codigo[6] === "C"){
                app.mostrarNivel_10 = false;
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
            setTimeout(() => {
                document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
            }, 50);
            
        },
    }
});