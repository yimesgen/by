import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import BatchList from "./BatchList.tsx";
import WarehousePermissionsList from "./WarehousePermissionsList.tsx";
import PaymentPendingAlertBox from "./components/PaymentPendingDialogBox/index.tsx";
import InvoiceInput from "./components/InvoiceInput.tsx";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import SeedDistributionForm from "./components/SeedDistributionForm.tsx";
const client = new QueryClient();

$(document).ready(() => {
  if (document.getElementById("seed-distribution-form")) {
    const er = createRoot(document.getElementById("seed-distribution-form") as any);
    er.render(<div><SeedDistributionForm /></div>);
  }
  if (document.getElementById("empty")) {
    const er = createRoot(document.getElementById("empty") as any);
    er.render(<div></div>);
  }
  if ($("#batch-list")?.length) {
    if ($("#batch-list-repack")?.length) {
      const root = createRoot(document.getElementById("batch-list")!);
      root.render(
        <StrictMode>
          <BatchList
            showZeroQuantityBatch={true}
            p_selector={"select2-productid-container"}
            p_value={"productid"}
            sw_selector={"select2-id_tw-container"}
            sw_value={"id_tw"}
            both
            name={"batch"}
            id={"batch-list"}
          />
        </StrictMode>
      );
    } else {
      const root = createRoot(document.getElementById("batch-list")!);
      root.render(
        <StrictMode>
          <BatchList
            showZeroQuantityBatch={true}
            p_selector={"select2-productid-container"}
            p_value={"productid"}
            sw_selector={"select2-id_sw-container"}
            sw_value={"id_sw"}
            tw_selector={"select2-id_tw-container"}
            tw_value={"id_tw"}
            name={"batch"}
            both
            id={"batch-list"}
          />
        </StrictMode>
      );
    }
  }
  if ($("#warehouse-permissions")?.length) {
    const cont = document.getElementById("warehouse-permissions")
    if (cont) {
      const root = createRoot(cont);
      root.render(<WarehousePermissionsList />);
    }
  }
  if (document.getElementsByName("batch_number")?.length) {
    const wrapper = document.createElement("div");
    wrapper.id = "batch_number_wrapper";
    document.getElementsByName("batch_number")?.[0]?.replaceWith(wrapper);
    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get("id");
    const newBatchInput = createRoot(
      document.getElementById("batch_number_wrapper")!
    );

    newBatchInput.render(
      <StrictMode>
        <BatchList
          productId={id}
          name={"batch_number"}
          tw_selector={"select2-id_entrepot-container"}
          tw_value={"id_entrepot"}
          both
        />
      </StrictMode>
    );
  }
  if ($("#batch_number")?.length) {
    const wrapper = document.createElement("div");
    wrapper.id = "batch_number_wrapper";
    document.getElementById("batch_number")?.replaceWith(wrapper);
    const urlParams = new URLSearchParams(window.location.search);
    const id = urlParams.get("id");
    const newBatchInput = createRoot(
      document.getElementById("batch_number_wrapper")!
    );
    newBatchInput.render(
      <StrictMode>
        <BatchList
          productId={id}
          name={"batch_number"}
          tw_selector={"select2-id_entrepot-container"}
          tw_value={"id_entrepot"}
          both
        />
      </StrictMode>
    );
  }
  if ($("#batch-list-repack")?.length) {
    const newBatchInput = createRoot(
      document.getElementById("batch-list-repack")!
    );
    newBatchInput.render(
      <StrictMode>
        <BatchList
          id={"batch-list-repack"}
          showQuantity={false}
          name={"batch_repack"}
          p_selector={"select2-productid_repack-container"}
          p_value={"productid_repack"}
          sw_selector={"select2-id_tw_repack-container"}
          sw_value={"id_tw_repack"}
        />
      </StrictMode>
    );
  }
  const invoiceInput = document.getElementsByClassName("sm-type-selector")?.[0];
  console.log("invoice input", invoiceInput);
  if (invoiceInput) {
    const ii = createRoot(invoiceInput);
    ii.render(
      <QueryClientProvider client={client}>
        <InvoiceInput />
      </QueryClientProvider>
    );
  }
  /**
   * 
   */
  // const notif_bag = document.createElement("div");
  // notif_bag.setAttribute("id", "notif-bag");
  // document.body.prepend(notif_bag);

  // const rootNotifBag = createRoot(notif_bag);
  // rootNotifBag.render(<PaymentPendingAlertBox />);
});
