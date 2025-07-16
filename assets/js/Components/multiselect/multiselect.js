import {filterArray} from "../functions/arrays.js"
export default{
    template:`
        <div class="form-control" v-clickout>
            <label class="form-label mb-0" :for="'selectMultiple'+tag" @click="show">{{title}}:</label>
            <div class="select-multiple-container d-flex position-relative">
                <div class="select-multiple" :id="'selectMultiple'+tag" :data-default="defaultData" :data-values="showData" @click="show"> {{showData}}</div>
                <ul class="select-multiple-content" v-show="isShow">
                    <input v-show="search=='true'" type="search" placeholder="buscar" v-model="strSearch">
                    <li>
                        <label :for="tag+'All'" >
                            <input type="checkbox"  value="all"  :id="'selectMultiple'+tag+'All'" @click="checkAll">
                            Todos
                        </label>
                    </li>
                    <slot :options="filteredOptions" />
                </ul>
            </div>
        </div>
    `,
    props:{
        title:{
            type:String,
            default:""
        },
        format:{
            type:String,
            default:"",
        },
        values:{
            type:Array,
            default:[],
        },
        tag:{
            type:String,
            default:""
        },
        defaultData:{
            type:String,
            default:""
        },
        placeholder:{
            type:String,
            default:"Seleccione"
        },
        options:{
            type:Array,
            default:[]
        },
        search:{
            type:String,
            default:"",
        },
        modelValue:{
            type:String,
            default:"",
        }
    },
    data(){
        return{
            isShow:false,
            intCheckAll:false,
            showData:"",
            strSearch:"",
        }
    },
    mounted(){
        this.validSelected();
    },
    methods:{
        validSelected:function(){
            if(this.showData == ""){
                this.showData = this.placeholder;
            }
        },
        getChecked:function(){

            const arrValues = this.values.length > 0 ? this.values : Object.keys(this.options[0])[0];
            const arrData = this.options.filter(function(e){return e.is_checked});
            const arrShow = [];
            const arrResult = [];
            arrData.forEach(function(e){
                arrValues.forEach(function(key){
                    
                });
                arrShow.push([e.id+'-'+e.nombre]);
            });
            this.showData = arrShow.join(",");
            this.validSelected();
            this.$emit("update:modelValue",this.showData);
        },
        checkAll:function(){
            this.intCheckAll = !this.intCheckAll;
            this.filteredOptions.forEach(e => {
                e.is_checked = this.intCheckAll;
            });
            this.getChecked();
        },
        show:function(){
            this.isShow = !this.isShow;
        },
    },
    computed:{
        filteredOptions:function(){
            const result = filterArray(this.options, this.strSearch);
            return result;
        },
    },
    directives:{
        clickout:{
            mounted(el, binding) {
                document.addEventListener("click",function(e){
                    if(!el.contains(e.target)){ binding.instance.isShow = false; }
                });
            },
        }
    }

}