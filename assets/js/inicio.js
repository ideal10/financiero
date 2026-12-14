/*
 * The home page (principal/inicio) is rendered by PHP. The script makes the
 * panels' lists scroll by themselves, opens the publications in modals and,
 * after logging in, the urgent ones' announcement.
 */
import { startTickers } from './Components/panelTicker.js';
import { enablePublicationDialogs, openAnnouncement } from './Components/publicationDialogs.js';

// Before the modals, so the links in the lists' copies open them too.
startTickers();
enablePublicationDialogs();
openAnnouncement();
