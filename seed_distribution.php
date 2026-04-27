<?php
// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/stock/class/entrepot.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formother.class.php';
require_once DOL_DOCUMENT_ROOT . '/fourn/class/fournisseur.commande.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/html.formproduct.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/modules/import/import_csv.modules.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/import.lib.php';
require_once DOL_DOCUMENT_ROOT . '/product/stock/class/mouvementstock.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
$title = $langs->trans('Seed Mass Distribution');

$hookmanager->initHooks(array('massstockmove'));

$errors = [];
$action = GETPOST('action');
if (!empty($action)) {
	if ($action == 'add_line' && $db != null) {
		$name = GETPOST('name');
		$kebele = GETPOST('kebele');
		$shalagi_number = GETPOST('shalagi_number');
		$qty = GETPOST('qty');
		$seed_type = GETPOST('seed_type');
		$batch = GETPOST('batch');

		if (empty($name)) {
			$errors['name'] = 'Name can not be empty.';
		}
		if (empty($kebele)) {
			$errors['kebele'] = 'Kebele can not be empty.';
		}
		if (empty($qty) || $qty <= 0) {
			$errors['qty'] = 'Quantity can not be empty or less than or equal to 0.';
		}
		// if (empty($shalagi_number)) {
		// 	$errors['shalagi_number'] = 'Shalagi number can not be empty.';
		// }
		if (empty($seed_type)) {
			$errors['product'] = 'Product can not be empty.';
		}

		$product = new Product($db);
		$product->fetch(0, $seed_type);

		$info = $product->load_stock();

		if (empty($product->stock_warehouse[$user->fk_warehouse]->detail_batch[$batch])) {
			$errors['no_batch'] = 'Insufficient batch balance at your warehouse.';
		}
		foreach ($product->stock_warehouse as $wh => $s) {
			if ($wh == $user->fk_warehouse && !empty($s->detail_batch[$batch]) && $s->detail_batch[$batch]->qty == 0) {
				$errors['stock_balance'] = 'Insufficient Amount';
				break;
			}
		}

		if (count($errors) > 0) {
			header('Content-Type: application/json', false, 400);
			echo json_encode(['errors' => $errors]);
			exit;
		} else {
			$wh_id = $user->fk_warehouse;
			$mv = new MouvementStock($db);
			$mv->type = 2;
			$mv->warehouse_id = $wh_id;
			$mv->origin_type = 'facture';
			$mv->qty = $qty;

			$customer = new Societe($db);
			$customer->name = GETPOST('name');
			$customer->client = 1;
			$customer->fournisseur = 0;
			$customer->phone= GETPOST('phone_number');

			$customer->get_codeclient();
			// $customer->code_client = 'IMP-SEED-' . $count;
			$customer->name .= '-IS-' . $seed_type;
			$customer->address = 'K: ' . GETPOST('kebele') . ' SN: ' . GETPOST('shalagi_number');
			$cat = new Categorie($db);
			$rs = $db->query('select * from ' . MAIN_DB_PREFIX . 'categorie where type  = 2 and label like \'%IMP-SEED%\'');

			$customer_id = $customer->create($user);
			if (!empty($rs) && $db->num_rows($rs) > 0) {
				$o = $db->fetch_object($rs);
				$customer->setCategories([$o->rowid], 'customer');
			}
			$customer->update(0, $user);
			$customer->fetch($customer_id);

			$invoice = new Facture($db);
			$invoice->socid = $customer_id;
			$invoice_line = new FactureLigne($db);
			$d = dol_now();
			$invoice->date = $d;
			$invoice_id = $invoice->create($user);
			$price = $product->getSellPrice($customer, $customer);
			//$invoice->lines[] = $invoice_line;
			$invoice->note_public = 'SALE OF IMP-SEED ' . $seed_type . ' FOR ' . $customer->id;
			$invoice->addline($product->label, floatval($price['pu_ht']), intval($qty), 0, 0, 0, $product->id);

			$invoice->validate($user);
			$invoice->update($user);

			$mv->origin_id = $invoice_id;
			$sm_id = $mv->livraison($user, $product->id, $wh_id, intval($qty), 0, 'IMP-SEED-SALE', '', '', '', $batch);

			echo json_encode([
				'customer' => [
					'id' => $customer->id,
					'name' => $customer->name,
					'kebele' => $customer->address,
					'shalagi_number' => $customer->address,
					'phone_number' => $customer->phone,
					'qty' => GETPOST('qty'),
					'seed_type' => GETPOST('seed_type'),
					'invoice_id' =>  $invoice->id,
					'invoice_link' => $invoice->getNomUrl(0, '', 0, 1),
					'invoice_label' => $invoice->ref,
					'date_created' => date('D, d M Y', $invoice->date),
					'total_price' => $invoice->total_ht
				],
			]);
			exit;
		}
	} else if ($action == 'list') {
		$limit = GETPOST('limit');
		$page = GETPOST('page');
		$q = 'select count(*) as total from ' . MAIN_DB_PREFIX . 'facture where note_public like \'%IMP-SEED%\'';
		$rs = $db->query($q);
		$count = 0;
		if (!empty($rs) && $db->num_rows($rs) > 0) {
			$o = $db->fetch_object($rs);
			$count = $o->total;
		}
		if (empty($limit) && empty($page)) {
			$limit = 35;
			$page = 0;
		}
		$offset = min($count, $limit * $page);
		$q = 'select rowid from ' . MAIN_DB_PREFIX . 'facture where note_public like \'%IMP-SEED%\' order by tms desc limit ' . $limit . ' offset ' . $offset;
		// $q = 'select rowid from ' . MAIN_DB_PREFIX . 'facture where note_public like \'%IMP-SEED%\' order by tms desc';
		$rs = $db->query($q);
		$day = dol_now();
		$out = [];
		if (!empty($rs) && $db->num_rows($rs) > 0) {
			$invoice = new Facture($db);
			$soc = new Societe($db);
			$row = null;
			while ($row = $db->fetch_row($rs)) {
				$invoice->fetch($row[0]);
				$soc->fetch($invoice->socid);
				$invoice->fetch_user($invoice->socid);
				$matches = [];
				// preg_match_all("//", $soc->address, $matches);
				list($kebele, $shalagi_number) = $matches[1];
				$out[] = [
					"id" => $soc->id,
					"invoice_id" => $invoice->id,
					"name" => $soc->name,
					"seed_type" => $invoice->lines[0]->description,
					"qty" => $invoice->lines[0]->qty,
					"kebele" => $soc->address,
					"shalagi_number" => $soc->address,
					'invoice_link' => $invoice->getNomUrl(0, '', 0, 1),
					'invoice_label' => $invoice->ref,
					'total_price' => $invoice->total_ht,
					'date_created' => date('D, d M Y', $invoice->date)
				];
			}
		}
		header("Content-Type: application/json");
		echo json_encode(['items' => $out, 'total' => $count, 'currentPage' => $page]);
		exit;
	}
}
llxHeader('', $title, $help_url, '', 0, 0, '', '', '', 'mod-product page-stock_massstomove');
?>
<div>
	<input type="hidden" value="<?= newToken() ?>" name="token" />
	<div id="seed-distribution-form">

	</div>
</div>
<?php
llxFooter();
?>
