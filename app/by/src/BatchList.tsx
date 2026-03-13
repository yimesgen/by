import { useEffect, useMemo, useState } from "react";
import styles from "./App.module.css";
import NewBatchDialog from "./NewBatchDialog";
import useWatcher from "./useWatcher";
import { API_URL } from "./const";
import "./index.css";
import { createRoot } from "react-dom/client";
const Hint = ({ id, message }: { id: string, message: string }) => {
  return (
    <span className="text-xs text-center" id={`${id}-hint`}>
      {message}
    </span>
  );
};
export default function BatchList({
  showZeroQuantityBatch = true,
  showQuantity = true,
  ...props
}) {
  const [batches, setBatches] = useState<Record<string, { wh_id: string, qty: number, sellby: string }[]>>();
  const { value: productId = props?.productId } = useWatcher(
    props?.p_selector,
    props?.p_value
  );
  const { value: tw, title: tw_name } = useWatcher(
    props?.tw_selector ?? "select2-id_tw-container",
    props?.tw_value ?? "id_tw"
  );
  const { value: sw, title: sw_name } = useWatcher(
    props?.sw_selector ?? "select2-id_sw-container",
    props?.sw_value ?? "id_sw"
  );
  const [selectedBatch, setSelectedBatch] = useState("");
  const [newBatchDialogOpen, setNewBatchDialogOpen] = useState(false);
  const pid = useMemo(() => {
    if (productId) return productId;
    else if (props?.productId) return props?.productId;
    else return 0;
  }, [productId, props?.productId]);
  const fetchBatchesForProduct = () => {
    if (pid)
      fetch(
        API_URL +
        `/custom/testmodule/massstockmove.php?action=fetchbatches&id_product=${pid}&${props?.byRef ? 'by_ref=true' : ''}`,
        {
          method: "get",
        }
      )
        .then((r) => r.json())
        .then((d) => {
          const { batch_info } = d;
          setBatches(batch_info);
        });
  };

  useEffect(() => {
    if (props?.id) {
      const selected_batch = document.getElementById(props?.id)?.dataset.id;

      console.log("data-id", selected_batch);
      if (selected_batch) {
        setSelectedBatch(selected_batch);
      }
    }
  }, []);

  useEffect(() => {
    if (productId) {
      fetchBatchesForProduct();
    }
  }, [productId]);
  useEffect(() => {
    if (productId) {
      fetchBatchesForProduct();
    }
  }, [props?.productId]);
  useEffect(() => {
    if (productId || props?.productId) {
      fetchBatchesForProduct();
    }
  }, []);

  const list = useMemo(() => {
    if (!batches) return null;
    const keys = Object.keys(batches);
    if (keys?.length) {
      return keys
        .filter((k) => {
          const qty = batches[k]?.find(
            (k) => (k.wh_id == sw) || !sw
          )?.qty;
          if (!showZeroQuantityBatch) return qty && qty > 0;
          return true;
        })
        .map((k) => {
          const qty = batches[k]?.find(
            (k) => (k.wh_id == sw) || !sw
          )?.qty;
          // console.log("option", selectedBatch, k, selectedBatch == k);

          return (
            <option value={k} selected={k == selectedBatch}>
              {k} {showQuantity && sw ? `- ${qty ?? 0}` : ``}
            </option>
          );
        });
    } else {
      return null;
    }
  }, [tw, batches, sw, selectedBatch]);
  const max_qty = useMemo(() => {
    if (selectedBatch && batches && sw) {
      const i = batches[selectedBatch]?.find?.((i) => i.wh_id == sw);
      if (i) {
        return i.qty;
      }
    }
    return 0;
  }, [tw, sw, batches, selectedBatch]);
  const wh_name = useMemo(() => {
    if (sw) {
      return sw_name;
    }
    return tw_name;
  }, [tw, sw, batches]);
  const sellby = useMemo(() => {
    return batches?.[selectedBatch]?.[0]?.sellby ?? "";
  }, [tw, sw, batches, selectedBatch]);
  useEffect(() => {
    if (props?.onBatchChange && selectedBatch) {
      props?.onBatchChange(selectedBatch)
    }
    const sb_m: any =
      document.getElementById("sellbymonth");
    const sb_y: any = document.getElementById("sellbyyear");
    const sb_d: any = document.getElementById("sellbyday");
    const sb: any = document.getElementById("sellby");
    if (sb_m && sb_y && sb_d && sellby) {
      const whole = sellby.split(" ")[0];
      const [year, month, day] = whole.split("-");
      sb_m.value = month;
      sb_y.value = year;
      sb_d.value = day;
      sb.value = whole;
    }
  }, [sellby, selectedBatch]);
  useEffect(() => {
    if (max_qty) {
      // const sb = document.getElementById("qty");
      // sb?.setAttribute("max", max_qty);
      const hint = document.getElementById("qty-hint-wrapper");
      if (hint) {
        const hintRoot = createRoot(hint);
        hintRoot.render(
          <Hint id="qty" message={"Max qty allowed " + max_qty} />
        );
        // hint.innerHTML = ;
      }
    }
  }, [max_qty]);
  return (
    <div className="flex flex-row items-center">
      {newBatchDialogOpen ? (
        <NewBatchDialog
          tw={tw}
          sw={sw}
          productId={pid}
          open={newBatchDialogOpen}
          onClose={() => {
            setNewBatchDialogOpen(false);
          }}
          onSuccess={() => {
            fetchBatchesForProduct();
          }}
        />
      ) : (
        <></>
      )}
      <div className="a-col">
        {sw && wh_name ? (
          <span style={{ fontSize: 10, fontStyle: "italic" }}>
            Showing quanity from {wh_name}
          </span>
        ) : (
          <></>
        )}
        <div className={styles.batchSelector + " " + "min-w-[250px] a-row"}>
          <select
            name={props?.name ? props?.name : "batch"}
            className="select select-ghost min-w-auto"
            onChange={(e) => {
              setSelectedBatch(e.target.value);
            }}
          >
            {list ? (
              [<option disabled>Select batch</option>, ...list]
            ) : (
              <option>No batch information</option>
            )}
          </select>
          <div>
            <button
              type="button"
              className="a-btn"
              onClick={() => {
                setNewBatchDialogOpen(true);
              }}
            >
              +
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
