export default{
    template:`
        <li>
            <label :for="'selectMultipleOption'+tag">
                <input type="checkbox"  :value="value" :id="'selectMultipleOption'+tag" :checked=checked>
                <slot/>
            </label>
        </li>
    `,
    props:{
        tag:"",
        value:"",
        checked:false,
    }
}