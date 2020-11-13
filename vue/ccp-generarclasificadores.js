var app = new Vue({
    el: '#myapp',
    data:{
        // search: {keyword: ''},
        // noMember: false,
        results: [],
        show_table_search: false,
        show_resultados: true,
        get_code: [],
        get_code_1: [],
        contador: 0,
        myStyle: {
            backgroundColor: 'gray'
        }
    },
  
    mounted: function(){
        this.fetchMembers();
    },
  
    methods:{

        estaEnArray: function(codigo_seleccionado){
            var parsedobj = JSON.parse(JSON.stringify(this.get_code));
            for(i=0;i<parsedobj.length;i++)
            {
                if(codigo_seleccionado[1].includes(parsedobj[i][0]))
                {
                    return true;
                }else{
                    return false;
                }
            }
        },

        selecciona_codigos: async function(codigos){
            var pattern = 1;
            var formData = new FormData();
                formData.append('codigo', codigos[1])
                formData.append('pattern', pattern)
                await axios.post('vue/ccp-generarclasificadores.php/?action=get_codigos', formData)
                .then((response) => {
                    this.get_code = response.data.codes;
                });
                var parsedobj = JSON.parse(JSON.stringify(this.get_code));
                console.log( this.get_code );
                for(i=0;i<parsedobj.length;i++)
                {
                    this.get_code_1.push(parsedobj[i][1]);
                }
        },
  
        fetchMembers: function(){
            axios.post('vue/ccp-generarclasificadores.php')
                .then(function(response){
                    app.results = response.data.codigos;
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