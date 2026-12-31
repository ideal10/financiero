/** What Vistas/Templates/stylebook.php prints: {url, actions, options, frame, screen}. */
export const page = JSON.parse(document.getElementById("page").textContent);

/** The action of the toolbar with that key, also inside a menu. */
export const findAction = (key) => page.actions.flatMap((action) => [action, ...(action.items ?? [])]).find((action) => action.key === key);

/** Whether the toolbar has that action, which the server gives only to who may do it. */
export const can = (key) => findAction(key) !== undefined;
