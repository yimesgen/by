import {
  useQuery,
} from "@tanstack/react-query";
import axios from "axios";
import { useEffect, useMemo, useState } from "react";
import styles from "./styles.module.css";
import { DOMAIN } from "../../const";

export default function InvoiceSearch(props: any) {
  const [invoice, setInvoice] = useState<{ rowid: number; label: string }>();
  const [searchKey, setSearchKey] = useState("");
  const [token, setToken] = useState();
  const qrySearch = useQuery({
    queryFn: () =>
      axios
        .post(`${DOMAIN}/compta/facture/list.php`, {
          token: token,
          formfilteraction: "list",
          action: "list",
          sortfield: "f.datef",
          sortorder: "DESC",
          search_status: ["", "-1"],
          contextpage: "invoicelist",
          socid: "0",
          mode: "",
          massaction: "0",
          pageplusoneold: "1",
          limit: "20",
          pageplusone: "1",
          search_sale: "-1",
          search_user: "-1",
          search_product_category: "-1",
          search_categ_cus: "-1",
          button_search_x: "x",
          search_ref: searchKey,
          search_date_start: "",
          search_date_startday: "",
          search_date_startmonth: "",
          search_date_startyear: "",
          search_date_end: "",
          search_date_endday: "",
          search_date_endmonth: "",
          search_date_endyear: "",
          search_datelimit_start: "",
          search_datelimit_startday: "",
          search_datelimit_startmonth: "",
          search_datelimit_startyear: "",
          search_datelimit_end: "",
          search_datelimit_endday: "",
          search_datelimit_endmonth: "",
          search_datelimit_endyear: "",
          search_company: "",
          search_montant_ht: "",
          search_montant_ttc: "",
          search_login: "",
          selectedfields:
            "f.ref,f.datef,f.date_lim_reglement,s.nom,f.total_ht,f.total_ttc,u.login,f.fk_statut,",
        })
        .then((data) => data.data?.data),
    enabled: false,
    queryKey: [searchKey],
  });
  const invoices = useMemo(() => {
    if (qrySearch.data && qrySearch.isSuccess) {
      return qrySearch.data;
    } else {
      return [];
    }
  }, [qrySearch.isSuccess, qrySearch.data]);
  const handleChange = (e: any) => {
    setSearchKey(e.target.value);
  };
  useEffect(() => {
    const tokenEl: any = document.getElementsByName("token")?.[0];
    if (tokenEl?.value) {
      setToken(tokenEl?.value);
    }
  }, []);

  return (
    <div className={styles.searchResultsContainer}>
      <input
        name="invoice-id"
        className=""
        type="text"
        placeholder="Invoice ID"
        value={invoice?.rowid}
        onChange={handleChange}
      />
      {!invoice && (
        <div className={styles.searchResults}>
          {invoices.map((i: any) => {
            <div
              onClick={() => {
                setInvoice(i);
                props?.onChange(i.rowid);
              }}
            >
              {i.label}
            </div>;
          })}
        </div>
      )}
    </div>
  );
}
