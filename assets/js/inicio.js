/*
 * The home page (principal/inicio) is rendered by PHP. The only script left
 * opens the urgent publications' announcement, when there is one.
 */
const announcement = document.getElementById('publication-announcement');
if (announcement !== null && typeof announcement.showModal === 'function') {
    announcement.showModal();
}
