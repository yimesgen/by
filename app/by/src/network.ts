import axios from "axios";
import { ADU_API } from "./const";

export const api = axios.create({
  baseURL: ADU_API,
});
