import {filterArray} from "../../utils/arrays.js";
export default{
    template:`
        <div class="form-control" v-clickout>
            <span class="form-label mb-0" @click="show">{{title}} <span v-if="required=='true'" class="text-danger fw-bolder">*</span>:</span>
            <div class="select-multiple-container d-flex position-relative">
                <div class="select-multiple" :id="'selectMultiple'+tag" ref="campo" @click="show"
                    :tabindex="isUnico ? 0 : null" :role="isUnico ? 'combobox' : null" :aria-expanded="isUnico ? String(isShow) : null" :aria-label="isUnico ? title : null" :title="isUnico ? showData : null"
                    @keydown.enter.prevent="abrirConTeclado" @keydown.space.prevent="abrirConTeclado" @keydown.down.prevent="abrirConTeclado"> {{showData}}</div>
                <div class="position-absolute w-100 h-100 d-flex justify-end align-items-center" @click="show">
                    <svg xmlns="http://www.w3.org/2000/svg" stroke-width="30" stroke="#000000" class="fs-" height="18px" viewBox="0 -960 960 960" width="18px" fill="#1f1f1f"><path d="M480-344 240-584l56-56 184 184 184-184 56 56-240 240Z"/></svg>
                </div>
                <ul class="select-multiple-content" :class="{ 'select-multiple-content--unico': isUnico }" ref="lista" v-show="isShow">
                    <input v-show="search=='true'" type="search" ref="buscador" style="position:sticky;top:0" :placeholder="isUnico ? 'Buscar…' : 'buscar'" v-model="strSearch"
                        @keydown.down="mover($event, 1)" @keydown.up="mover($event, -1)" @keydown.enter="elegirActiva" @keydown.esc="cerrarConTeclado" @keydown.tab="cerrarConTeclado">
                    <li v-show="all=='true'">
                        <label :for="'selectMultiple'+tag+'All'" >
                            <input type="checkbox"  v-model="intCheckAll"  :id="'selectMultiple'+tag+'All'" @click="checkAll">
                            Todos
                        </label>
                    </li>
                    <slot :options="filteredOptions"/>
                    <li v-if="isUnico && !filteredOptions.length" class="text-center">Sin resultados</li>
                </ul>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errors" :key="index">{{data}}</li></ul>
        </div>
    `,
    props:{
        required:{
            type:String,
            default:'false'
        },
        title:{ //Titulo o nombre de la etiqueta
            type:String,
            default:"" 
        },
        format:{ //Separador para formatear los datos seleccionados
            type:String,
            default:"",
        },
        values:{ //Son los valores que se van tomar en cuenta al momento de actualizar la propiedad enlazada con v-model
            type:Array,
            default:[],
        },
        showup:{ //Son las llaves del arreglo que se utilizarán al mostrar el resultado de los datos seleccionados
            type:Array,
            default:[],
        },
        tag:{ //Etiqueta para diferenciar el seleccionador de los demás
            type:String,
            default:""
        },
        placeholder:{ //Texto por defecto al cargar el seleccionador
            type:String,
            default:"Seleccione"
        },
        options:{ //Son las opciones a mostrar dentro del seleccionador
            type:Array,
            default:[]
        },
        search:{ //Habilita si el seleccionador tiene buscador o no
            type:String,
            default:"",
        },
        modelValue:{ //Propiedad que se enlaza con la directiva v-model
            type:Array,
            default:[],
        },
        all:{ //Mostrar o no opción de elegir todos
            type:String,
            default:"true",
        },
        errors:{ //Mensajes de error debajo del campo
            type:Array,
            default:() => [],
        }
    },
    data(){
        return{
            isShow:false,
            intCheckAll:false,
            showData:"",
            valueData:"",
            strSearch:"",
            dataFiltered:[],
            intActiva:0, //Con all="false": la opción señalada con las flechas
        }
    },
    provide(){
        //Proveeo este componente para hacer las injecciones en sus componentes hijos 
        //para utilizar todas sus propiedades y métodos
        return{
            multiSelect:this,
        }
    },
    mounted(){
        this.setDefault();
        this.validSelected();
    },
    methods:{
        //Asigna valores por defecto
        setDefault:function(){
            if(this.options && this.options.length > 0){
                const defaultKey = this.values.length > 0 ? this.values[0] : Object.keys(this.options[0])[0];
                const selectedValues = Array.isArray(this.modelValue) 
                    ? this.modelValue.map(v => String(v)) 
                    : (this.modelValue !== null && this.modelValue !== undefined && this.modelValue !== '' ? [String(this.modelValue)] : []);
                this.options.forEach(e => {
                    e.is_checked = selectedValues.includes(String(e[defaultKey]));
                });
                this.getChecked(false);
            } else {
                this.showData = "";
                this.valueData = [];
                this.validSelected();
            }
        },
        //Si no hay datos seleccionados, me muestra el valor asignado en el placeholder
        validSelected:function(){
            if(this.showData == ""){
                this.showData = this.placeholder;
            }
        },
        //Muestra los datos seleccionados
        getChecked:function(emitEvents = true){
            if (!this.options || this.options.length === 0) {
                this.showData = "";
                this.valueData = [];
                this.validSelected();
                return;
            }
            const format = this.format;
            const arrValues = this.values.length > 0 ? this.values : [Object.keys(this.options[0])[0]];
            const arrShowUp = this.showup.length > 0 ? this.showup : [Object.keys(this.options[0])[0]];
            const arrData = this.options.filter(function(e){return e.is_checked});
            const arrShow = [];
            const arrResult = [];
            arrData.forEach(function(e){
                const tempValues = [];
                const tempShowUp = [];
                arrValues.forEach(function(key){tempValues.push(e[key]);});
                arrShowUp.forEach(function(key){tempShowUp.push(e[key]);});
                arrResult.push(tempValues.join(format));
                arrShow.push(tempShowUp.join(format));
            });
            this.showData = arrShow.join(",");
            this.valueData = arrResult;
            this.validSelected();
            if (emitEvents) {
                this.$emit("update:modelValue",this.valueData);
                this.$emit("change",this.valueData);
            }
        },
        //Selecciona todas o ninguna de las opciones
        checkAll:function(){
            this.intCheckAll = !this.intCheckAll;
            this.filteredOptions.forEach(e => {
                e.is_checked = this.intCheckAll;
            });
            this.getChecked();
        },
        //Selecciona una opción
        checkOption:function(itemOrIndex){
            let targetItem = null;
            if (typeof itemOrIndex === 'number') {
                targetItem = this.filteredOptions[itemOrIndex];
            } else if (itemOrIndex && typeof itemOrIndex === 'object') {
                targetItem = itemOrIndex;
            }
            if (!targetItem) return;

            if (!this.isUnico) {
                targetItem.is_checked = !targetItem.is_checked;
                this.getChecked();
                this.intCheckAll = this.filteredOptions.every(function(e){return e.is_checked});
            } else {
                this.options.forEach(element => {
                    element.is_checked = false;
                });
                targetItem.is_checked = true;
                this.getChecked();
                this.strSearch = "";
                this.isShow = false;
            }
        },
        //Muestra o no las opciones
        show:function(){
            this.isShow = !this.isShow;
        },
        //Con all="false" la lista se maneja con el teclado: flechas, Enter y Esc
        abrirConTeclado:function(){
            if(this.isUnico && !this.isShow){ this.show(); }
        },
        cerrarConTeclado:function(evento){
            if(!this.isUnico){ return; }
            if(evento.key == "Escape"){ evento.preventDefault(); }
            this.isShow = false;
            this.$refs.campo.focus();
        },
        mover:function(evento, paso){
            if(!this.isUnico){ return; }
            evento.preventDefault();
            this.intActiva = Math.max(0, Math.min(this.filteredOptions.length - 1, this.intActiva + paso));
            this.mostrarActiva();
        },
        elegirActiva:function(evento){
            if(!this.isUnico){ return; }
            evento.preventDefault();
            if(this.filteredOptions[this.intActiva]){
                this.$refs.campo.focus();
                this.checkOption(this.intActiva);
            }
        },
        mostrarActiva:function(){
            this.$nextTick(() => this.$refs.lista.querySelector(".select-multiple-opcion--activa")?.scrollIntoView({ block: "nearest" }));
        },
    },
    computed:{
        //all="false": se elige una sola opción
        isUnico:function(){
            return this.all === false || this.all === "false";
        },
        filteredOptions:function(){
            if(this.isUnico){
                //Todas las palabras, en cualquier orden y sin tildes, en el texto que se ve
                const normal = (texto) => String(texto).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
                const palabras = normal(this.strSearch).split(/\s+/).filter(Boolean);
                return (this.options ?? []).filter((opcion) => {
                    const texto = normal(this.showup.map((llave) => opcion[llave]).join(this.format));
                    return palabras.every((palabra) => texto.includes(palabra));
                });
            }
            const result = filterArray(this.options, this.strSearch);
            this.dataFiltered = result;
            return result;
        },
    },
    watch:{
        //Avisa al cerrar la lista, para que la pantalla busque una sola vez y no en cada casilla
        isShow(isShow){
            if(!isShow){ this.$emit("cerrar"); }
            if(this.isUnico && isShow){
                this.strSearch = "";
                this.intActiva = Math.max(0, this.filteredOptions.findIndex((opcion) => opcion.is_checked));
                this.$nextTick(() => this.$refs.buscador.focus({ preventScroll: true }));
                this.mostrarActiva();
            }
        },
        strSearch(){
            this.intActiva = 0;
        },
        //Se observa una vez la propiedad para monitorear cualquier cambio en la misma 
        //con el propósito de asignar los valores por defecto
        modelValue:{
            deep: true,
            handler(){ this.setDefault();}
        },
        options:{
            deep: true,
            handler(){ this.setDefault();}
        },
    },
    directives:{
        // Se crea la directiva para cerrar el contenedor de las opciones al momento de hacer
        // un click por fuera del seleccionador
        clickout:{
            mounted(el, binding) {
                document.addEventListener("click",function(e){
                    if(!el.contains(e.target)){ binding.instance.isShow = false; }
                });
            },
        }
    }

}
