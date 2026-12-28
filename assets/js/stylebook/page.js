/** What Vistas/Templates/stylebook.php prints: {url, actions, frame, screen}. */
export const page = JSON.parse(document.getElementById("page").textContent);

/** Whether the toolbar has that action, which the server gives only to who may do it. */
export const can = (key) => page.actions.some((action) => action.key === key);
