/** Puts a screen on the page, with the library and the frame it goes in. */
import { AppFrame } from "./frame.js";
import { PeriodField } from "./period_field.js";

/** @param {object} screen  a component whose template starts with <app-frame> */
export const mountScreen = (screen) => Vue.createApp(screen).use(window.Stylebook).component("AppFrame", AppFrame).component("PeriodField", PeriodField).mount("#app");
