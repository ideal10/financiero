/** A long list that is already here, drawn in blocks as it is scrolled, so the page does not fill with thousands of rows at once. */
const { computed, getCurrentInstance, ref, watch } = Vue;

const ROWS_PER_BLOCK = 200;

/**
 * For the `rows` and @end of <ui-table fill> or <ui-search-page>. Another list
 * starts again at its first row. Call it in the setup of the screen.
 *
 * @param {() => object[]} readRows  the whole list
 */
export function useRowBlocks(readRows) {
    const { proxy } = getCurrentInstance();
    const count = ref(ROWS_PER_BLOCK);

    watch(readRows, () => {
        count.value = ROWS_PER_BLOCK;
        proxy.$el.querySelector(".ui-table-wrap--fill")?.scrollTo(0, 0);
    });

    return {
        visible: computed(() => readRows().slice(0, count.value)),
        showMore() {
            if (count.value < readRows().length) {
                count.value += ROWS_PER_BLOCK;
            }
        },
    };
}
