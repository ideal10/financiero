/**
 * A form in steps, for <ui-step-form>: back is always possible, and forward
 * only up to the first step with something missing, which is said on trying
 * to leave it and not before.
 */
const { computed, ref } = Vue;

/**
 * @param {{label: string, text: string}[]} definition
 * @param {() => {step: number, name: string, isReady: boolean}[]} readRequirements  what saving needs; step counts from 0
 * @param {() => string[]} readNotes  the line under the name of each step
 */
export function useSteps(definition, readRequirements, readNotes) {
    const last = definition.length - 1;
    const current = ref(0);
    /** How far the user has come: only those steps show as done. */
    const reached = ref(0);
    const isMissingShown = ref(false);

    const missingIn = (step) => readRequirements().filter((requirement) => !requirement.isReady && requirement.step === step);
    const firstIncomplete = () => definition.findIndex((_, step) => missingIn(step).length > 0);

    function show(step, withMissing = false) {
        current.value = step;
        reached.value = Math.max(reached.value, step);
        isMissingShown.value = withMissing;
    }

    function goTo(step) {
        const stop = firstIncomplete();
        const isStopped = step > current.value && stop >= 0 && stop < step;
        show(isStopped ? stop : step, isStopped);
    }

    return {
        current,
        goTo,
        isLast: computed(() => current.value === last),
        steps: computed(() => definition.map((step, index) => ({
            ...step,
            note: readNotes()[index],
            state: index === current.value ? "current" : index < reached.value && missingIn(index).length === 0 ? "done" : "pending",
        }))),
        missing: computed(() => {
            const names = isMissingShown.value ? missingIn(current.value).map((requirement) => requirement.name) : [];
            return names.length ? `Falta: ${names.join(", ")}` : "";
        }),
        /** A saved document opens at the end, with every step done. */
        openLast: () => show(last),
        /** Goes to the first thing missing; false when nothing is. */
        showMissing() {
            const stop = firstIncomplete();
            if (stop >= 0) {
                show(stop, true);
            }
            return stop >= 0;
        },
        goToLast: () => goTo(last),
    };
}
