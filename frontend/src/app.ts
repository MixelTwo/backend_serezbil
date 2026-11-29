import { initAuth } from "./auth.js";
import { initCatalog } from "./catalog.js";
import { initAdmin } from "./admin.js";
import { initOrders, initCheckIn } from "./orders.js";

initAuth();
initCatalog();
initAdmin();
initOrders();
initCheckIn();
