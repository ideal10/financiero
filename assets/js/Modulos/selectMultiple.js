export function setDefaultCheckMultipleSelect(){
    const multiSelects = document.querySelectorAll(".select-wrapper");
    multiSelects.forEach(e => { 
        const arrCheckBoxes = [];
        const selectChildren = e.children;
        const selectHeader = selectChildren[0];
        const selectList = selectChildren[1];
        const listChildren = Array.from(selectList.getElementsByTagName("li"));
        if(selectHeader.getAttribute("data-default")){
            const arrDefault = selectHeader.getAttribute("data-default").split(",");
            for (let i = 0; i < listChildren.length; i++) {
                const li = listChildren[i];
                const checkBox = li.children[0].children[0];
                if(arrDefault.length > 0){
                    if(checkBox.value != "all"){
                        arrDefault.forEach(element => {
                            if(element==i){
                                checkBox.checked = true
                                arrCheckBoxes.push(checkBox.value);
                            }
                        });
                    }
                }
            }
            if(arrCheckBoxes.length > 0 ){
                const selectedItems = arrCheckBoxes.join();
                selectHeader.setAttribute("data-values",selectedItems);
                selectHeader.innerHTML = selectedItems;
            }
        }
    });
    return multiSelects;
}