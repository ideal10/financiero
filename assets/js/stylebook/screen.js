/** Puts a screen on the page, with the library and the frame it goes in. */
import { AppFrame } from "./frame.js";

/** @param {object} screen  a component whose template starts with <app-frame> */
export const mountScreen = (screen) => Vue.createApp(screen).use(window.Stylebook).component("AppFrame", AppFrame).mount("#app");
