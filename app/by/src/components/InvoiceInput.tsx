import { useEffect, useState } from "react";
import AduButton from "../AduButton";
import InvoiceSearch from "./InvoiceSearch.tsx";



export default function InvoiceInput() {
  const types = [
    "issue",
    "repack",
    "return",
    "purchase",
    "transfer",
    "reconciliation",
    "customer-return",
  ];
  const [data, setData] = useState({
    type: "",
    invoiceId: "",
  });
  useEffect(() => {
    const setype = (document.getElementsByName("setype-selected") as any)?.[0]?.value;
    console.log(setype);

    if (setype) {
      setData({ ...data, type: setype });
    }
    const invoice_id = (document.getElementsByName("invoice-id-selected") as any)?.[0]
      ?.value;
    console.log(invoice_id);

    if (invoice_id) {
      setData({ ...data, invoiceId: invoice_id });
    }
  }, []);
  useEffect(() => {
    const selectedTypeEl = document.getElementsByName("setype-selected")?.[0];
    if (selectedTypeEl) {
      setData({
        ...data,
        type: selectedTypeEl.getAttribute("value")?.toString() ?? "",
      });
    }
  }, []);

  return (
    <>
      
        <input type="hidden" name="action" value="selectype" />
        <div className="a-col">
          <div className="a-row">
            <span className={"a-label"}>Stock Entry Type</span>
            <select
              name="setype"
              className="type-select"
              onChange={(e) => setData({ ...data, type: e.target.value })}
            >
              {types.map((t) => {
                return (
                  <option value={t} selected={data.type == t}>
                    {t
                      .split("-")
                      .map((k) => k.slice(0, 1).toUpperCase() + k.slice(1))
                      .join(" ")}
                  </option>
                );
              })}
            </select>
          </div>
          {data.type == "customer-return" && (
            <div className="flex flex-row items-center justify-start">
              <span className="text-lg font-bold border-b-[1px] px-2 mx-2">
                Invoice Id
              </span>
              <InvoiceSearch
                onChange={(v:any) => {
                  setData({ ...data, invoiceId: v });
                }}
              />
            </div>
          )}
          <div className="a-vp-row">
            <AduButton onClick={() => {}} value={"Select"} />
          </div>
        </div>
    </>
  );
}
