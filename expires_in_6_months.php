<?php

require('../../main.inc.php');
require_once(DOL_DOCUMENT_ROOT . '/product/class/product.class.php');
$limit = 15;
$page = !empty(GETPOSTINT('page')) ? GETPOSTINT('page') : 0;

// Check if user has permission to read products (adjust permission if needed)
$result = restrictedArea($user, 'produit|service');
llxHeader('', "Products Expiring in 6 Months", '', '', 0, 0, '', '', '', '', '');


// Calculate the date 6 months from now
$sixMonthsFromNow = strtotime('+6 months', time());
$formattedSixMonthsFromNow = date('Y-m-d', $sixMonthsFromNow);

// Initialize product object
$product = new Product($db);

// Array to store products with expiring sell-by dates
$expiringProducts = array();

// Fetch all active products (you might want to filter further based on your needs)
if ($db) {
	$now = dol_now();
	$after_six_months = strtotime('+6 months', $now);
	$query = "SELECT p.rowid, p.ref, p.label, p.barcode,  if(pl.sellby < '" . date('Y-m-d', $now) . " 00:00:00', 1, 0) as expired, p.price, p.price_ttc, p.price_base_type, p.entity, p.fk_product_type, p.tms as datem, p.duration, p.tosell as statut, p.tobuy, p.seuil_stock_alerte, p.desiredstock, p.stock, p.tosell, p.tobuy, p.tobatch, ps.fk_entrepot, ps.reel, e.rowid as warehouse_id,e.ref as warehouse_ref, e.lieu as warehouse_lieu, e.fk_parent as warehouse_parent, pb.batch, pb.eatby as oldeatby, pb.sellby as oldsellby, pl.rowid as lotid, pl.eatby, pl.sellby, SUM(pb.qty) as stock_physique, COUNT(pb.rowid) as nbinbatchtable FROM " . MAIN_DB_PREFIX . "product as p LEFT JOIN " . MAIN_DB_PREFIX . "product_stock as ps on p.rowid = ps.fk_product LEFT JOIN " . MAIN_DB_PREFIX . "entrepot as e on ps.fk_entrepot = e.rowid LEFT JOIN " . MAIN_DB_PREFIX . "product_batch as pb on pb.fk_product_stock = ps.rowid LEFT JOIN " . MAIN_DB_PREFIX . "product_lot as pl on pl.fk_product = p.rowid AND pl.batch = pb.batch WHERE p.entity IN (1) AND e.entity IN (1) AND p.fk_product_type <> '1' AND p.tobatch > 0  AND pl.sellby <= '" . date('Y-m-d', $after_six_months) . " 23:59:59' GROUP BY p.rowid, p.ref, p.label, p.barcode, p.price, p.price_ttc, p.price_base_type, p.entity, p.fk_product_type, p.tms, p.duration, p.tosell, p.tobuy, p.seuil_stock_alerte, p.desiredstock, p.stock, p.tosell, p.tobuy, p.tobatch, ps.fk_entrepot, ps.reel, e.ref, e.lieu, e.fk_parent, pb.batch, pb.eatby, pb.sellby, pl.rowid, pl.eatby, pl.sellby order by pl.sellby asc limit 15 offset " . $page * 15;
	$qry_count = "SELECT  COUNT(pb.rowid) as total FROM " . MAIN_DB_PREFIX . "product as p LEFT JOIN " . MAIN_DB_PREFIX . "product_stock as ps on p.rowid = ps.fk_product LEFT JOIN " . MAIN_DB_PREFIX . "entrepot as e on ps.fk_entrepot = e.rowid LEFT JOIN " . MAIN_DB_PREFIX . "product_batch as pb on pb.fk_product_stock = ps.rowid LEFT JOIN " . MAIN_DB_PREFIX . "product_lot as pl on pl.fk_product = p.rowid AND pl.batch = pb.batch WHERE p.entity IN (1) AND e.entity IN (1) AND p.fk_product_type <> '1' AND p.tobatch > 0  AND pl.sellby <= '" . date('Y-m-d', $after_six_months) . " 23:59:59' GROUP BY p.rowid, p.ref, p.label, p.barcode, p.price, p.price_ttc, p.price_base_type, p.entity, p.fk_product_type, p.tms, p.duration, p.tosell, p.tobuy, p.seuil_stock_alerte, p.desiredstock, p.stock, p.tosell, p.tobuy, p.tobatch, ps.fk_entrepot, ps.reel, e.ref, e.lieu, e.fk_parent, pb.batch, pb.eatby, pb.sellby, pl.rowid, pl.eatby, pl.sellby order by pl.sellby asc   ";
	// echo $query;
	$resql = $db->query($query);
	$res_qry_count = $db->query($qry_count);
	if ($res_qry_count && $db->num_rows($res_qry_count) > 0) {
		$count = $db->fetch_object($res_qry_count);
		$count = $count->total;
	}

	if ($resql) {
		$num = $db->num_rows($resql);
		dol_syslog("getProductSellByDate - Number of products found: " . $num);

		while ($obj = $db->fetch_object($resql)) {
			$expiringProducts[] = $obj;
		}
		$db->free($resql);
		$out = '';

		// Output the list of expiring products
		if (!empty($expiringProducts)) {
			$out .= "<h2 class=\"text-lg font-bold mb-2 text-center\">Products with Sell-By Dates Ending in Less Than 6 Months:</h2>";
			$out .= "<h3 class>Page: " . ($page + 1) . "</h3>";

			$out .= '<div class="div-table-responsive tm-product-list a-striped">';
			$out .= "<div class='a-vp-row'><div>Reference</div><div>Label</div><div>Expires After/ Expired On</div><div>Batch</div><div>Quantity</div><div>Warehouse</div></div>";
			foreach ($expiringProducts as $item) {
				// if ($item->stock_physique  <= 0) {
				// 	continue;
				// }
				$expires_on_or_expires_after_days = !$item->expired ? "In " . ceil((strtotime($item->sellby) - $now) / (60 * 60 * 24)) . ' days ' : "" . $item->sellby;
				$out .= "<div class='a-row " . ($item->expired == 1 ? 'a-expired' : '') . "' ><div> <a class='font-bold' href='" . dol_buildpath('/product/card.php?id=' . $item->rowid, 1) . "'>" . $item->ref . "</a></div><div class='font-bold'>" . $item->label . "</div><div>" . ($expires_on_or_expires_after_days) . "</div><div><a href='" . dol_buildpath('/product/reassortlot.php?sref=' . $item->ref . '&search_batch=' . $item->batch, 1) . "'>" . $item->batch . "</a></div><div>" . $item->stock_physique . "</div><div><a href='" . dol_buildpath('/product/stock/movement_list.php?idproduct=' . $item->rowid . '&search_warehouse=' . $item->warehouse_id . '&search_batch=' . $item->batch, 1) . "'>" . $item->warehouse_ref . "</a></div></div>";
			}
			$out .= "<div class='a-vp-row'>";
			// Previous page

			$pages = $count % $limit;

			if ($page > 0) {
				$out .= "<a class='a-btn' href='" . dol_buildpath('/custom/testmodule/expires_in_6_months.php?page=' . ($page - 1), 1) . "'>Previous Page</a>";
			}
			if ($pages > $page) {
				$out .= "<a class='a-btn' href='" . dol_buildpath('/custom/testmodule/expires_in_6_months.php?page=' . ($page + 1), 1) . "'>Next Page</a>";
			}

			$out .= "</div>";
			$out .= "</div>";
		} else {
			$out .= "<p>No products found with sell-by dates ending in less than 6 months.</p>";
		}
	} else {
		dol_syslog("Error fetching products: " . $db->lasterror());
		$out .= "Error fetching product data.";
	}
	print $out;
	// End of page
	llxFooter();
	$db->close();
}
