/**
 * The size of the letter each user chooses, among the four of the library.
 * It is kept in this browser; Vistas/Templates/stylebook.php puts it on the
 * page before it paints.
 */
const { ref } = Vue;
const KEY = "uiText";

export const TEXT_SIZES = [
    { value: "small", label: "Letra pequeña" },
    { value: "normal", label: "Letra normal" },
    { value: "large", label: "Letra grande" },
    { value: "larger", label: "Letra muy grande" },
];

export const textSize = ref(document.documentElement.dataset.uiText);

export function setTextSize(size) {
    textSize.value = size;
    document.documentElement.dataset.uiText = size;
    localStorage.setItem(KEY, size);
}
