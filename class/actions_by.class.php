<?php
/* Copyright (C) 2023		Laurent Destailleur			<eldy@users.sourceforge.net>
 * Copyright (C) 2026		SuperAdmin
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    by/class/actions_by.class.php
 * \ingroup by
 * \brief   Example hook overload.
 *
 * TODO: Write detailed description here.
 */

require_once DOL_DOCUMENT_ROOT . '/core/class/commonhookactions.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';


/**
 * Class ActionsBY
 */
class ActionsBY extends CommonHookActions
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();


	/**
	 * @var mixed[] Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var ?string String displayed by executeHook() immediately after return
	 */
	public $resprints;

	/**
	 * @var int		Priority of hook (50 is used if value is not defined)
	 */
	public $priority;


	/**
	 * Constructor
	 *
	 *  @param	DoliDB	$db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	public function completeAjaxReturnArray(&$params)
	{
		global $row;
		$obj = new Product($this->db);
		$obj->fetch($params['obj']->rowid);
		$obj->fetch_optionals();

		// Append uom to label of product.
		$row['label'] =  $row['label'] . ' - ' . $obj->array_options['options_uom'];
		return 0;
	}
// 	public function completeTabsHead($parameters, &$object, $action, $hookmanager)
// 	{
// // print($object);
// $object->label = $object->label . ' - ' . $object->array_options['option_uom'];
// 	}
	/**
	 * Execute action
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonObject		$object		The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 *                           				=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function getNomUrl($parameters, &$object, &$action)
	{
		global $db, $langs, $conf, $user;
		$this->resprints = '';
		return 0;
	}

	public function formObjectOptions(&$params,&$obj,&$action,$hookmanager)
	{
		if(preg_match('/accounting_dao/i',$params['context']))
			{

				print($obj);
				}
	}
	/**
	 * Overload the doActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		$error = 0; // Error counter

		global $user;
		$sm_type = GETPOST('sm_type');

		$ac = GETPOST('action');
		if (empty($ac) && preg_match('/productcard/i', $parameters['context'])) {
			$object->label = $object->label . ' - ' . $object->array_options['options_uom'];
		} else if (preg_match("/stockmovementlist/", $parameters['context']) && !empty($sm_type)) {
			// Set form search parameters.
			global $search_date_start, $search_movement;
			$search_movement = $sm_type;
			$search_date_start = time();
		} else
		if (in_array($parameters['currentcontext'], ['expensereportcard']) || preg_match('/expensereportcard/i', $parameters['context'])) {
			// When an invoice is validated.
			if ($action == 'confirm_approve') {
				if (isModEnabled('accounting')) {
					require_once DOL_DOCUMENT_ROOT . '/accountancy/class/accountingjournal.class.php';
					$acc = new AccountingJournal($this->db);
					$amount = 0;
					foreach ($object->lines as $line) {
						$amount = $line->total_ht;
						$journal_data = ['ER-' . $object->id . '-' . $line->id => ['blocks' => [[[
							'doc_date' => dol_now(),
							'doc_ref' => $object->id,
							'numero_compte' => 111,
							'label_compte' => 'Cash And Cash Equivalents',
							'fk_doc' => $object->id,
							'fk_docdet' => $line->id,
							'credit' => $amount,
							'debit' => 0,
							'piece_num' => $object->id,
							'doc_type' => 'expense_report',
							'doc_lim_reglement' => $object->date_modification,
							'code_journal' => 'ER',
							'label_operation' => $object->ref . ': ' . $line->id
						], [
							'doc_type' => 'expense_report',
							'piece_num' => $object->id,
							'doc_date' => dol_now(),
							'doc_ref' => $object->id,
							'doc_lim_reglement' => $object->date_modification,
							'numero_compte' => !empty($line->type_fees_accountancy_code) ? $line->type_fees_accountancy_code : 5,
							'label_compte' => 'Expenses',
							'fk_doc' => $object->id,
							'fk_docdet' => $line->id,
							'debit' => $amount,
							'credit' => 0,
							'code_journal' => 'ER',
							'label_operation' => $object->ref . ': ' . $line->id
						]]]]];
						$res = $acc->writeIntoBookkeeping($user, $journal_data);
						if ($res < 0) {
							$error += 1;
							$errors[] = 'Unable to write to Accounting.';
						}
					}
				}
			}
		}

		if (in_array('productcard', $parameters) || preg_match('/productcard/i', $parameters['context'])) {
			$_SESSION['action_action'] = $action;
		}

		if (in_array('arrayfields', array_keys($parameters))) {
			global $extrafieldsobjectprefix;
			if (array_search($extrafieldsobjectprefix . 'uom', array_keys($parameters['arrayfields']))) {
				$elements = array_splice($parameters['arrayfields'], array_search($extrafieldsobjectprefix . 'uom', array_keys($parameters['arrayfields'])), 1);
				$parameters['arrayfields'] = array_merge($elements, $parameters['arrayfields']);
			}
		}

		if (in_array($parameters['currentcontext'], ['invoicelist:main']) || preg_match('/invoicelist:main/i', $parameters['context'])) {
			if ($action == 'makepayment_confirm') {
				require_once DOL_DOCUMENT_ROOT . '/compta/paiement/class/paiement.class.php';
				$toselect = [];
				$arrayofselected = is_array($toselect) ? $toselect : array();
				$fac = new Facture($this->db);
				if (count($arrayofselected) > 0) {
					require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
					$paid = array_filter($arrayofselected, function ($v) use ($fac) {
						$r = $fac->fetch($v);
						if ($r > 0 && $fac->status != 1) {
							return true;
						}
						return false;
					});
					if (count($paid) > 0) {
						$this->error += 1;
						$this->errors = ['Some of the invoices are already paid.'];
						return -1;
					}
				}
			}
		}


		if (in_array($parameters['currentcontext'], ['paiementcard']) || preg_match('/paiementcard/i', $parameters['context'])) {
			if ($action == 'confirm_paiement') {
				$facids = array_map(function ($v) {
					list($r, $id) = explode('_', $v);
					return $id;
				}, array_filter(array_keys($_POST), function ($v) {
					if (preg_match('/amount_\d+/', $v)) {
						return true;
					}
					return false;
				}));
				if (is_array($facids)) {
					require_once DOL_DOCUMENT_ROOT . '/compta/paiement/class/paiement.class.php';
					$fac = new Facture($this->db);
					foreach ($facids  as $facid) {
						$r = $fac->fetch(intval($facid));
						if ($r > 0 && $fac->status != 1) {
							$this->errors = ['One of the invoices is already paid or has invalid status.'];
							return -1;
						}
					}
				}

				global $accountid, $re;
				$_POST['paiementcode'] = 'LIQ';
				$re = dol_now();
				$accountid = '1';
				$_date = date('m/d/Y', dol_now());
				list($remonth, $reday, $reyear) = explode('/', $_date);
				$_POST['re'] = $_date;
				$_POST['reday'] = intval($reday);
				$_POST['reyear'] = intval($reyear);
				$_POST['remonth'] = intval($remonth);
			}
		}

		if (in_array($parameters['currentcontext'], ['takeposinvoice']) || preg_match('/takeposinvoice/i', $parameters['context'])) {
			if ($action == 'updateqty') {
				$batches = [];
				foreach (array_values($object->lines) as $value) {
					$batches[$value->id] = [$value->batch, $value->warehouse_id];
				}
				$_SESSION['takepos_' . $object->id] = $batches;
			}
		}
		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {	    // do something only for the context 'somecontext1' or 'somecontext2'
			// Do what you want here...
			// You can for example load and use call global vars like $fieldstosearchall to overwrite them, or update the database depending on $action and GETPOST values.

			if (!$error) {
				$this->results = array('myreturn' => 999);
				$this->resprints = 'A text to show';
				return 0; // or return 1 to replace standard code
			} else {
				$this->errors[] = 'Error message';
				return -1;
			}
		}

		return 0;
	}

	/**
	 * Inject additional js and css files needed by the module.
	 */
	public function llxHeader(&$parameters, &$hookmanager)
	{
		// print_r($parameters);
		if (empty($parameters['arrayofjs'])) {
			$parameters['arrayofjs'] = [];
		}
		if (empty($parameters['arrayofcss'])) {
			$parameters['arrayofcss'] = [];
		}
		if (in_array($parameters['currentcontext'], ['main'])) {
			$parameters['arrayofjs'] = ['https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4'];
			$parameters['arrayofjs'] = ['/by/app/by/dist/assets/index.js',];
			$parameters['arrayofcss'] = ['/by/app/by/dist/assets/index.css'];
		}
		return 0;
	}
	/**
	 * Add menu items to the left side bar.
	 *
	 */

	/**
	 * Apply modifications on an object before being used for display or other tasks.
	 */
	public function loadStaticObject(&$params, &$obj, &$action, $hookmanager)
	{
		// In this case if product label is 'test-product' then it's uom is 'LITER'  it's display label or takeposlabel will be 'test-product - LITER'.
		if (in_array($params['currentcontext'], array('productservicelist')) || preg_match('/productservicelist/i', $params['context'])) {
			$o = $params['staticdata'];
			$obj->fetch($o->rowid);
			$obj->fetch_optionals($o->rowid);
			$c_label = !empty($obj->array_options['options_takeposlabel']) ? trim($obj->array_options['options_takeposlabel']) : '';
			if ($c_label != '') {
				$o->label = $c_label;
			}
			return 0;
		}
	}

	public function printObjectLine($parameters, &$object, &$action, $hookmanager)
	{
		// Hide monetary values from supplier order lines to prevent information leakage.
		if (preg_match("/ordersuppliercard/", $parameters['context'])) {
			global $user;

			$g = new UserGroup($this->db);
			$grps = $g->listGroupsForUser($user->id);
			$owner_grps = array_filter($grps, function ($k) {
				return $k->name == dolibarr_get_const($this->db, 'BY_PARAM_OWNER_GROUP');
			});
			if (count($owner_grps) == 0) {
				foreach ($object->lines as &$line) {
					$p = new Product($this->db);
					$p->fetch($line->fk_product);
					$line->total_ht = 0;
					$line->total_ttc = 0;
					$line->subprice = $p->price;
					$line->multicurrency_subprice = $p->price;
				}
			}
		}
	}

	public function tabContentViewSupplierOrder($params, &$object, &$action, $hookmanager)
	{
		// Hide supplier order aggregate monetary values to prevent information leakage via employees.
		if (preg_match("/ordersuppliercard/", $params['context'])) {
			global $user;
			$g = new UserGroup($this->db);
			$grps = $g->listGroupsForUser($user->id);
			$owner_grps = array_filter($grps, function ($k) {
				return $k->name == dolibarr_get_const($this->db, 'BY_PARAM_OWNER_GROUP');
			});
			if (count($owner_grps) == 0) {
				$object->total_tva = 0;
				$object->total_ttc = 0;
				$object->total_ht = 0;
			}
		}
	}



	/**
	 * Overload the doMassActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function doMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $conf, $user, $langs;

		$error = 0; // Error counter

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			// @phan-suppress-next-line PhanPluginEmptyStatementForeachLoop
			foreach ($parameters['toselect'] as $objectid) {
				// Do action on each object id
			}

			if (!$error) {
				$this->results = array('myreturn' => 999);
				$this->resprints = 'A text to show';
				return 0; // or return 1 to replace standard code
			} else {
				$this->errors[] = 'Error message';
				return -1;
			}
		}

		return 0;
	}


	/**
	 * Overload the addMoreMassActions function : replacing the parent's function with the one below
	 *
	 * @param	array<string,mixed>	$parameters     Hook metadata (context, etc...)
	 * @param	CommonObject		$object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function addMoreMassActions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		$error = 0; // Error counter
		$disabled = 1;

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {		// do something only for the context 'somecontext1' or 'somecontext2'
			$this->resprints = '<option value="0"' . ($disabled ? ' disabled="disabled"' : '') . '>' . $langs->trans("BYMassAction") . '</option>';
		}

		if (!$error) {
			return 0; // or return 1 to replace standard code
		} else {
			$this->errors[] = 'Error message';
			return -1;
		}
	}



	/**
	 * Execute action before PDF (document) creation
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonObject		$object		Object output on PDF
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 *											=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function beforePDFCreation($parameters, &$object, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0;
		$deltemp = array();
		dol_syslog(get_class($this) . '::executeHooks action=' . $action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		// @phan-suppress-next-line PhanPluginEmptyStatementIf
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {
			// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}

	/**
	 * Execute action after PDF (document) creation
	 *
	 * @param	array<string,mixed>	$parameters	Array of parameters
	 * @param	CommonDocGenerator	$pdfhandler	PDF builder handler
	 * @param	string				$action		'add', 'update', 'view'
	 * @return	int								Return integer <0 if KO,
	 * 											=0 if OK but we want to process standard actions too,
	 *											>0 if OK and we want to replace standard actions.
	 */
	public function afterPDFCreation($parameters, &$pdfhandler, &$action)
	{
		global $conf, $user, $langs;
		global $hookmanager;

		$outputlangs = $langs;

		$ret = 0;
		$deltemp = array();
		dol_syslog(get_class($this) . '::executeHooks action=' . $action);

		/* print_r($parameters); print_r($object); echo "action: " . $action; */
		// @phan-suppress-next-line PhanPluginEmptyStatementIf
		if (in_array($parameters['currentcontext'], array('somecontext1', 'somecontext2'))) {
			// do something only for the context 'somecontext1' or 'somecontext2'
		}

		return $ret;
	}



	/**
	 * Overload the loadDataForCustomReports function : returns data to complete the customreport tool
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	?string				$action 		Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager    Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function loadDataForCustomReports($parameters, &$action, $hookmanager)
	{
		global $langs;

		$langs->load("by@by");

		$this->results = array();

		$head = array();
		$h = 0;

		if ($parameters['tabfamily'] == 'by') {
			$head[$h][0] = dol_buildpath('/module/index.php', 1);
			$head[$h][1] = $langs->trans("Home");
			$head[$h][2] = 'home';
			$h++;

			$this->results['title'] = $langs->trans("BY");
			$this->results['picto'] = 'by@by';
		}

		$head[$h][0] = 'customreports.php?objecttype=' . $parameters['objecttype'] . (empty($parameters['tabfamily']) ? '' : '&tabfamily=' . $parameters['tabfamily']);
		$head[$h][1] = $langs->trans("CustomReports");
		$head[$h][2] = 'customreports';

		$this->results['head'] = $head;

		$arrayoftypes = array();
		//$arrayoftypes['by_myobject'] = array('label' => 'MyObject', 'picto'=>'myobject@by', 'ObjectClassName' => 'MyObject', 'enabled' => isModEnabled('by'), 'ClassPath' => "/by/class/myobject.class.php", 'langs'=>'by@by')

		$this->results['arrayoftype'] = $arrayoftypes;

		return 0;
	}

	public function completeTakePosInvoiceHeader($parameters, &$object, &$action)
	{
		if (in_array($parameters['currentcontext'], ['takeposinvoice']) || preg_match('/takeposinvoice/i', $parameters['context'])) {
			if ($action == 'updateqty') {
				if (isset($_SESSION['takepos_' . $object->id])) {
					foreach ($_SESSION['takepos_' . $object->id] as  $det_id => $value) {
						# code...
						if (!empty($value[0]) && $value[0] !== null) {
							$this->db->query("update " . MAIN_DB_PREFIX . 'facturedet set batch = "' . $value[0] . '" where rowid = ' . $det_id);
						}
					}
				}
				unset($_SESSION['takepos_' . $object->id]);
			}
		}
	}

	/**
	 * Overload the restrictedArea function : check permission on an object
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param   CommonObject    	$object         The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer <0 if KO,
	 *												=0 if OK but we want to process standard actions too,
	 *												>0 if OK and we want to replace standard actions.
	 */
	public function restrictedArea($parameters, &$action, $hookmanager)
	{
		global $user;
		$g = new UserGroup($this->db);
		if (count(array_filter($g->listGroupsForUser($user->id), function ($k) {
			return $k->name == dolibarr_get_const($this->db, 'BY_PARAM_OWNER_GROUP');
		})) > 0) {
			return 1;
		}
		if (preg_match("/takeposfrontend/", $parameters['context'])) {
			$nbloop = getDolGlobalInt('TAKEPOS_NUM_TERMINALS');
			for ($i = 1; $i <= $nbloop; $i++) {
				$warehouse = getDolGlobalInt('CASHDESK_ID_WAREHOUSE' . $i);

				if (!empty($warehouse) && $warehouse == $user->fk_warehouse) {
					$_SESSION['takeposterminal'] = $i;
					setcookie("takeposterminal", (string) $i, (time() + (86400 * 354)), '/', '', (empty($dolibarr_main_force_https) ? false : true), true); // Permanent takeposterminal var in a cookie
					return 1;
				}
			}

			$_SESSION['takeposterminal'] = -1;

			setcookie("takeposterminal", (string) -1, (time() + (86400 * 354)), '/', '', (empty($dolibarr_main_force_https) ? false : true), true); // Permanent takeposterminal var in a cookie
			return accessforbidden();
		}


		return 0;
	}
	// public function restrictedArea($parameters, $object, &$action, $hookmanager)
	// {
	// 	global $user;

	// 	if ($parameters['features'] == 'myobject') {
	// 		if ($user->hasRight('by', 'myobject', 'read')) {
	// 			$this->results['result'] = 1;
	// 			return 1;
	// 		} else {
	// 			$this->results['result'] = 0;
	// 			return 1;
	// 		}
	// 	}

	// 	return 0;
	// }

	/**
	 * Execute action completeTabsHead
	 *
	 * @param	array<string,mixed>	$parameters		Array of parameters
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	string				$action			'add', 'update', 'view'
	 * @param	HookManager			$hookmanager	Hookmanager
	 * @return	int									Return integer <0 if KO,
	 *												=0 if OK but we want to process standard actions too,
	 *												>0 if OK and we want to replace standard actions.
	 */
	public function completeTabsHead(&$parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $conf, $user;


		if (!isset($parameters['object']->element)) {
			return 0;
		}
		if ($parameters['mode'] == 'remove') {
			// used to make some tabs removed
			return 0;
		} elseif ($parameters['mode'] == 'add') {
			$langs->load('by@by');
			// used when we want to add some tabs
			$counter = count($parameters['head']);
			$element = $parameters['object']->element;
			$id = $parameters['object']->id;
			// verifier le type d'onglet comme member_stats où ça ne doit pas apparaitre
			// if (in_array($element, ['societe', 'member', 'contrat', 'fichinter', 'project', 'propal', 'commande', 'facture', 'order_supplier', 'invoice_supplier'])) {
			if (in_array($element, ['context1', 'context2'])) {
				$datacount = 0;

				$parameters['head'][$counter][0] = dol_buildpath('/by/by_tab.php', 1) . '?id=' . $id . '&amp;module=' . $element;
				$parameters['head'][$counter][1] = $langs->trans('BYTab');
				if ($datacount > 0) {
					$parameters['head'][$counter][1] .= '<span class="badge marginleftonlyshort">' . $datacount . '</span>';
				}
				$parameters['head'][$counter][2] = 'byemails';
				$counter++;
			}
			if ($counter > 0 && (int) DOL_VERSION < 14) {  // @phpstan-ignore-line
				$this->results = $parameters['head'];
				// return 1 to replace standard code
				return 1;
			} else {
				// From V14 onwards, $parameters['head'] is modifiable by reference
				return 0;
			}
		} else {
			// Bad value for $parameters['mode']
			return -1;
		}
	}


	/**
	 * Overload the showLinkToObjectBlock function : add or replace array of object linkable
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata (context, etc...)
	 * @param	CommonObject		$object			The object to process (an invoice if you are in invoice module, a propale in propale's module, etc...)
	 * @param	?string				$action			Current action (if set). Generally create or edit or null
	 * @param	HookManager			$hookmanager	Hook manager propagated to allow calling another hook
	 * @return	int									Return integer < 0 on error, 0 on success, 1 to replace standard code
	 */
	public function showLinkToObjectBlock($parameters, &$object, &$action, $hookmanager)
	{
		// $myobject = new MyObject($object->db);
		// $this->results = array('myobject@by' => array(
		// 	'enabled' => isModEnabled('by'),
		// 	'perms' => 1,
		// 	'label' => 'LinkToMyObject',
		// 	'sql' => "SELECT t.rowid, t.ref, t.ref as 'name' FROM " . $this->db->prefix() . $myobject->table_element . " as t "
		// ),);

		return 1;
	}
	/* Add other hook methods here... */
	function printFieldListWhere($parameters, &$object, &$action, $hookmanager) {}
}
