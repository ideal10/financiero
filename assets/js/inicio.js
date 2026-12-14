/*
 * The home page (principal/inicio) is rendered by PHP. The script opens the
 * publications in modals and, after logging in, the urgent ones'
 * announcement.
 */
import { enablePublicationDialogs, openAnnouncement } from './Components/publicationDialogs.js';

enablePublicationDialogs();
openAnnouncement();
