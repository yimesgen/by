import { ChangeEvent, memo, useEffect, useRef, useState } from "react";
import { API_URL } from "./const";
import axios from "axios";
export const NewBatchDialog = memo(
  ({
    productId,
    tw = "",
    sw = "",
    open,
    onClose,
    onSuccess,
  }: {
    productId: string;
    tw?: string;
    sw?: string;
    open?: boolean
    onClose: () => void 
    onSuccess: (arg:any) => void 
  }) => {
    const token = useRef("");
    const [errors, setErrors] = useState<any>();
    const [batchData, setBatchData] = useState({
      productId,
      name: "",
      sellBy: "",
      qty: 0,
    });
    useEffect(() => {
      token.current = (document.querySelector("input[name='token']") as any)?.value;
    }, []);
    useEffect(() => {
      setBatchData({ ...batchData, productId });
    }, [productId]);
    const handleSave = () => {
      // if (!sw || !batchData.productId || !batchData.name || !batchData.sellBy) {
      //   alert("Invalid form data. Please check the values.");
      //   return;
      // }
      const fd = new URLSearchParams();

      fd.set("sellby", batchData.sellBy);
      fd.set("product_id", `${Number(batchData.productId)}`);
      fd.set("label", batchData.name);
      fd.set("qty", `${batchData.qty}`);
      fd.set("tw", `${tw}`);
      fd.set("sw", `${sw}`);
      axios
        .post(
          API_URL +
            `/custom/testmodule/massstockmove.php?action=createbatch&token=${token.current}`,
          fd
        )
        .then((r) => {
          onSuccess(r.data);
          onClose();
        })
        .catch((e) => {
          // console.log(e);

          // alert(e?.message);
          setErrors(e?.response?.data?.errors);
        });
    };
    const handleChange =
      (key: string) =>
      (e: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
        setBatchData({ ...batchData, [key]: e.target.value });
      };
    if (open)
      return (
        <dialog className={"a-dialog bg-white"} open={true}>
          <div className="p-4 bg-gray-50 flex-col gap-4 justify-center md:w-[50vw] sm:w-full">
            <div className="alert">
              {(errors &&
                Object.keys(errors)
                  ?.filter((j) => !["label", "sellby"].includes(j))
                  ?.map((k) => {
                    return <div>{errors[k]}</div>;
                  })) ??
                ""}
            </div>
            <label className="a-row w-full items-center">
              <span className="flex-1 a-label">Batch Name</span>
              <input
                className="flex-[3] p-2"
                type="text"
                name="new-batch-name"
                onChange={handleChange("name")}
              />
            </label>
            <div className="text-right a-row a-error-text">
              {errors?.label ?? ""}
            </div>
            <label className="a-row w-full items-center">
              <span className="flex-1 a-label">Sellby</span>
              <input
                className="flex-[3] p-2"
                type="date"
                name="sellBy"
                onChange={handleChange("sellBy")}
              />
            </label>
            <div className="text-right a-row a-error-text">
              {errors?.sellby ?? ""}
            </div>
            <div className="items-center justify-center a-vp-row a-hp-row">
              <button
                type="button"
                className={"a-btn"}
                onClick={handleSave}
                value="Save"
              >
                Save
              </button>
              <button
                type="button"
                className={"a-btn"}
                onClick={() => {
                  onClose();
                }}
              >
                close
              </button>
            </div>
          </div>
        </dialog>
      );
    return <></>;
  }
);
export default NewBatchDialog;
