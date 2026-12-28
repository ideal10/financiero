/** What a form has that is not saved, and the questions before losing it. */
const { computed, onBeforeUnmount, ref } = Vue;

/**
 * @param {() => any} read  the values the user can change
 */
export function useUnsavedChanges(read) {
    const print = () => JSON.stringify(read());
    const saved = ref(null);
    const isDirty = computed(() => saved.value !== null && print() !== saved.value);
    let isLeaving = false;

    function onLeave(event) {
        if (isDirty.value && !isLeaving) {
            event.preventDefault();
        }
    }
    window.addEventListener("beforeunload", onLeave);
    onBeforeUnmount(() => window.removeEventListener("beforeunload", onLeave));

    return {
        isDirty,
        /** What is on screen is what is saved. */
        markSaved() {
            saved.value = print();
        },
        /** Goes to another page after saving, without asking. */
        leaveTo(url) {
            isLeaving = true;
            window.location.href = url;
        },
        /** Asks before something replaces the form; true when there is nothing to lose. */
        async canDiscard() {
            return !isDirty.value || window.Stylebook.confirm({
                title: "Hay cambios sin guardar", message: "Si continúa, se perderán los cambios.", tone: "danger",
                confirmText: "Descartar cambios", cancelText: "Seguir editando",
            });
        },
    };
}
