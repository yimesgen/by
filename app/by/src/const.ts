const prod = window.location.host.includes("adudawe");
const AGRO_CHEM = window.location.host.includes("agro-chem") ? "agro-chem" : "";
const LATI = window.location.host.includes("lati") ? "lati" : "";
const BARITE= window.location.host.includes("barite") ? "barite" : "";
const HUMAN = window.location.host.includes("human") ? "human" : "";

const TEST = "test-erp";

const BRANCH = AGRO_CHEM || HUMAN || BARITE || LATI || TEST;
export const API_URL = prod
  ? `https://${BRANCH}.adudawe.com/`
  : "http://localhost/dolibarr/";
export const NOTIFICATIONS_URL = prod
  ? `https://${BRANCH}.adudawe.com/notifications/list/`
  : "http://localhost:3000/list/";
export const CONFIRM_URL = prod
  ? `https://${BRANCH}.adudawe.com/notifications/confirm/`
  : "http://localhost:3000/confirm/";


export const DOMAIN = prod
  ? `https://${BRANCH}.adudawe.com`
  : "http://localhost/dolibarr";
export const ADU_API = prod
  ? `https://${BRANCH}.adudawe.com/custom/testmodule/`
  : "http://localhost:3000/custom/testmodule/";
