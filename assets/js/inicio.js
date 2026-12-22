/*
 * The home page (principal/inicio) is rendered by PHP. The script makes the
 * panels' lists scroll by themselves, takes the events that end while the
 * page is open off the Agenda panel, opens the publications in modals and,
 * after logging in, the urgent ones' announcement.
 */
import { startTickers } from './Components/panelTicker.js';
import { removeEndedItems } from './Components/endedItems.js';
import { enablePublicationDialogs, openAnnouncement } from './Components/publicationDialogs.js';

// Before the modals, so the links in the lists' copies open them too.
startTickers();
removeEndedItems();
enablePublicationDialogs();
openAnnouncement();
