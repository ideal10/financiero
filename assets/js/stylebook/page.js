/** What Vistas/Templates/stylebook.php prints: {url, actions, frame, screen}. */
export const page = JSON.parse(document.getElementById("page").textContent);

/** The action of that key, on the toolbar or inside one of its menus. */
export const findAction = (key) => page.actions.flatMap((action) => action.items ?? [action]).find((action) => action.key === key);

/** Whether the toolbar has that action, which the server gives only to who may do it. */
export const can = (key) => findAction(key) !== undefined;
