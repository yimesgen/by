import styles from "./App.module.css";

export default function Dialog({ children, open = false, onClose }: any) {
  return (
    <dialog className={[open ? "" : styles.hidden, styles.dialog].join(" ")}>
      <div className="modal z-[1007]">
        <div className="modal-box">
          <div className={styles["dialogHeader"]}>
            <button type="button" onClick={onClose}>
              Close
            </button>
          </div>
          <div className={styles.dialogContent}>{children}</div>
        </div>
      </div>
    </dialog>
  );
}
