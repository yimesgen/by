import { useEffect } from "react";
import styles from "./styles.module.css";
import { CONFIRM_URL, NOTIFICATIONS_URL } from "../../const";
import axios from "axios";
let eventSource: null | EventSource = null;
export default function PaymentPendingAlertBox() {
  useEffect(() => {
    eventSource = new EventSource(
      NOTIFICATIONS_URL + `?clientId=${localStorage.getItem("user_id")}`
    );
    eventSource?.addEventListener("error", () => {
      eventSource?.close();
    });
    eventSource.addEventListener("notif", async (e) => {
      const img = "/dolibarr/public/theme/common/user_anonymous.png";
      const data = JSON.parse(e.data);
      for (const item of data) {
        const notification = new Notification(item.content, {
          // body: item.content,
          icon: img,
        });
        notification.onshow = async () => {};
        notification.onclick = () => {
          if (item?.url) window.open(item?.url);
          notification.close();
        };
      }
      const ids = data.map((k:any) => k.id);
      if (ids?.length) {
        await axios.post(CONFIRM_URL, {
          ids,
          clientId: localStorage.getItem("user_id"),
        });
      }
      console.log(e.data);
    });
    return () => {
      eventSource?.close();
    };
  }, []);
  return (
    <div
      className={styles.pendingPaymentsContainer}
      id="pending-payments-container"
    >
      {/* <h1>Notifications Appear Here.</h1> */}
    </div>
  );
}
