<?php

/* Copyright (C) 2025 SuperAdmin
 * Copyright (C) 2024		MDW							<mdeweerd@users.noreply.github.com>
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
 * \file    core/triggers/interface_99_modTestModule_TestModuleTriggers.class.php
 * \ingroup testmodule
 * \brief   Example trigger.
 *
 * Put detailed description here.
 *
 * \remarks You can create other triggers by copying this one.
 * - File name should be either:
 *      - interface_99_modTestModule_MyTrigger.class.php
 *      - interface_99_all_MyTrigger.class.php
 * - The file must stay in core/triggers
 * - The class name must be InterfaceMytrigger
 */

require_once DOL_DOCUMENT_ROOT . '/core/triggers/dolibarrtriggers.class.php';
if (!class_exists('Facture')) {
	require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
}


/**
 *  Class of triggers for TestModule module
 */
class InterfaceBYTriggers extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		parent::__construct($db);
		$this->family = "demo";
		$this->description = "BY triggers.";
		$this->version = self::VERSIONS['dev'];
		$this->picto = 'by@by';
	}

	public function adjust_stock_accounts($amount, $object)
	{
		global $user;
		if (isModEnabled('accounting')) {
			require_once DOL_DOCUMENT_ROOT . '/accountancy/class/accountingjournal.class.php';
			$acc = new AccountingJournal($this->db);
			if (!empty($object->label) && !empty($object->type)) {
				if (
					preg_match("/Stock\scorrection.*/", $object->label)
				) {
					$journal_data = ['OD-' . $object->id => ['blocks' => [[[
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'numero_compte' => 3,
						'label_compte' => 'Equity',
						'fk_doc' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'fk_docdet' => 0,
						'debit' => $amount,
						'credit' => 0,
						'piece_num' => $object->id,
						'doc_type' => 'supplier_invoice',
						'doc_lim_reglement' => $object->tms,
						'code_journal' => 'OD',
						'label_operation' =>
						isset($object->origin_id) ? 'Stock Mov. CORRECT-' . $object->origin_id
							: 'Stock Mov. P/BI'
					], [
						'doc_type' => 'supplier_invoice',
						'piece_num' => $object->id,
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'doc_lim_reglement' => $object->tms,
						'numero_compte' => 131,
						'label_compte' => 'Merchandise',
						'fk_doc' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'fk_docdet' => 0,
						'credit' => $amount,
						'debit' => 0,
						'code_journal' => 'OD',
						'label_operation' => isset($object->origin_id) ? 'Stock Mov: CORRECT' . $object->origin_id : 'Stock Mov. P/BI'
					]]]]];
					$res = $acc->writeIntoBookkeeping($user, $journal_data);
					if ($res < 0) {
						$this->errors[] = "Error while writing to bookkeeping";
					}
					return 1;
				} elseif (
					preg_match("/(PURCHASE|BEGINNING).*/", $object->label)
				) {
					$journal_data = ['OD-' . $object->id => ['blocks' => [[[
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'numero_compte' => 3,
						'label_compte' => 'Equity',
						'fk_doc' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'fk_docdet' => 0,
						'debit' => 0,
						'credit' => $amount,
						'piece_num' => $object->id,
						'doc_type' => 'supplier_invoice',
						'doc_lim_reglement' => $object->tms,
						'code_journal' => 'OD',
						'label_operation' =>
						isset($object->origin_id) ? 'Stock Mov. P/BI-' . $object->origin_id
							: 'Stock Mov. P/BI'
					], [
						'doc_type' => 'supplier_invoice',
						'piece_num' => $object->id,
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'doc_lim_reglement' => $object->tms,
						'numero_compte' => 131,
						'label_compte' => 'Merchandise',
						'fk_doc' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'fk_docdet' => 0,
						'debit' => $amount,
						'credit' => 0,
						'code_journal' => 'OD',
						'label_operation' => isset($object->origin_id) ? 'Stock Mov: P/BI' . $object->origin_id : 'Stock Mov. P/BI'
					]]]]];
					$res = $acc->writeIntoBookkeeping($user, $journal_data);
					if ($res < 0) {
						$this->errors[] = "Error while writing to bookkeeping";
					}
					return 1;
				} elseif (preg_match('/(TakePOS\s\-\sInvoice.*)|(IMP-SEED-SALE.*)/', $object->label)) {
					$p_id = !empty($object->fk_product) ? $object->fk_product . '-' : '-';
					$label = 'SM-SALE-' . $p_id . (isset($object->origin_id) ? $object->origin_id : '');
					$journal_data = ['OD-' . $object->id => ['blocks' => [[[
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'numero_compte' => 521,
						'label_compte' => 'Cost Of Sales',
						'fk_doc' => $object->id,
						'fk_docdet' => 0,
						'debit' => $amount,
						'credit' => 0,
						'piece_num' => $object->id,
						'doc_type' => 'stock_movement',
						'doc_lim_reglement' => $object->tms,
						'code_journal' => 'OD',
						'label_operation' => $label
					], [
						'doc_type' => 'stock_movement',
						'piece_num' => $object->id,
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'doc_lim_reglement' => $object->tms,
						'numero_compte' => 131,
						'label_compte' => 'Merchandise',
						'fk_doc' => $object->id,
						'fk_docdet' => 0,
						'debit' => 0,
						'credit' => $amount,
						'code_journal' => 'OD',
						'label_operation' => $label
					]]]]];
					$res = $acc->writeIntoBookkeeping($user, $journal_data);
					if ($res < 0) {
						$this->errors[] = "Error while writing to bookkeeping";
					}
					return 1;
				} elseif (preg_match("/(CUSTOMER\-RETURN).*/", $object->label)) {
					$journal_data = ['OD-' . $object->id => ['blocks' => [[[
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'numero_compte' => 521,
						'label_compte' => 'Cost Of Sales',
						'fk_doc' => $object->id,
						'fk_docdet' => 0,
						'credit' => $amount,
						'debit' => 0,
						'piece_num' => $object->id,
						'doc_type' => 'stock_movement',
						'doc_lim_reglement' => $object->tms,
						'code_journal' => 'OD',
						'label_operation' => isset($object->origin_id) ? 'Cust. Return' . $object->origin_id : 'Cust. Return'
					], [
						'doc_type' => 'stock_movement',
						'piece_num' => $object->id,
						'doc_date' => dol_now(),
						'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
						'doc_lim_reglement' => $object->tms,
						'numero_compte' => 131,
						'label_compte' => 'Merchandise',
						'fk_doc' => $object->id,
						'fk_docdet' => 0,
						'credit' => 0,
						'debit' => $amount,
						'code_journal' => 'OD',
						'label_operation' => isset($object->origin_id) ? 'Cust. Return' . $object->origin_id : 'Cust. Return'
					]]]]];
					$res = $acc->writeIntoBookkeeping($user, $journal_data);
					if ($res < 0) {
						$this->errors[] = "Error while writing to bookkeeping";
					}
					return 1;
				}
			}
		}
	}
	/**
	 * Function called when a Dolibarr business event is done.
	 * All functions "runTrigger" are triggered if file
	 * is inside directory core/triggers
	 *
	 * @param string        $action     Event action code
	 * @param CommonObject  $object     Object
	 * @param User          $user       Object user
	 * @param Translate     $langs      Object langs
	 * @param Conf          $conf       Object conf
	 * @return int                      Return integer <0 if KO, 0 if no triggered ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (!isModEnabled('testmodule')) {
			return 0; // If module is not enabled, we do nothing
		}

		// Put here code you want to execute when a Dolibarr business events occurs.
		// Data and type of action are stored into $object and $action

		// You can isolate code for each action in a separate method: this method should be named like the trigger in camelCase.
		// For example : COMPANY_CREATE => public function companyCreate($action, $object, User $user, Translate $langs, Conf $conf)
		$methodName = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', strtolower($action)))));
		$callback = array($this, $methodName);
		if (is_callable($callback)) {
			dol_syslog(
				"Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . ". id=" . $object->id
			);

			return call_user_func($callback, $action, $object, $user, $langs, $conf);
		}

		// Or you can execute some code here
		switch ($action) {
			// Users
			//case 'USER_CREATE':
			//case 'USER_MODIFY':
			//case 'USER_NEW_PASSWORD':
			//case 'USER_ENABLEDISABLE':
			//case 'USER_DELETE':

			// Actions
			//case 'ACTION_MODIFY':
			//case 'ACTION_CREATE':
			//case 'ACTION_DELETE':

			// Groups
			//case 'USERGROUP_CREATE':
			//case 'USERGROUP_MODIFY':
			//case 'USERGROUP_DELETE':

			// Companies
			//case 'COMPANY_CREATE':
			//case 'COMPANY_MODIFY':
			//case 'COMPANY_DELETE':

			// Contacts
			//case 'CONTACT_CREATE':
			//case 'CONTACT_MODIFY':
			//case 'CONTACT_DELETE':
			//case 'CONTACT_ENABLEDISABLE':

			// Products
			// case 'PRODUCT_CREATE':
			//case 'PRODUCT_MODIFY':
			//case 'PRODUCT_DELETE':
			//case 'PRODUCT_PRICE_MODIFY':
			//case 'PRODUCT_SET_MULTILANGS':
			//case 'PRODUCT_DEL_MULTILANGS':

			//Stock movement
			case 'STOCK_MOVEMENT':
				$amount = 0;
				$product = new Product($this->db);
				$product->fetch($object->product_id);
				$cost = 0;
				if (!empty($product->cost_price) && $product->cost_price > 0) {
					$cost = $product->cost_price;
				} elseif (!empty($product->pmp) && $product->pmp > 0) {
					$cost = $product->pmp;
				} else {
					$use_cogs_estim = dolibarr_get_const($this->db, 'BY_PARAM_USE_PERCENTAGE_FOR_COGS_ESTIMATE');
					$use_cogs_estim_val = dolibarr_get_const($this->db, 'BY_PARAM_USE_PERCENTAGE_FOR_COGS_ESTIMATE_VALUE');
					if ($use_cogs_estim) {
						$rs = $this->db->query('select max(pp.price_ttc) as price_ttc ,max(pp.price) as price from llxxa_product p join llxxa_product_price pp on p.rowid = pp.fk_product where p.rowid =' . $product->rowid);
						if ($rs && $this->db->num_rows($rs) > 0) {
							$price_row = $rs->fetch_object();
							if ($price_row->price) {
								$cost = $use_cogs_estim_val * $price_row->price;
							} else {
								$cost = $use_cogs_estim_val * $price_row->price_ttc;
							}
						}
					} else {
						$this->errors[] = 'Unable to record Cost of Goods Sold for the sale.';
					}
				}
				// If it is a purchase done via PO
				$amount = abs($object->qty) * $cost;
				$this->adjust_stock_accounts($amount, $object);
				break;
			//MYECMDIR
			//case 'MYECMDIR_CREATE':
			//case 'MYECMDIR_MODIFY':
			//case 'MYECMDIR_DELETE':

			// Sales orders
			//case 'ORDER_CREATE':
			//case 'ORDER_MODIFY':
			//case 'ORDER_VALIDATE':
			//case 'ORDER_DELETE':
			//case 'ORDER_CANCEL':
			//case 'ORDER_SENTBYMAIL':
			//case 'ORDER_CLASSIFY_BILLED':     // TODO Replace it with ORDER_BILLED
			//case 'ORDER_CLASSIFY_UNBILLED':   // TODO Replace it with ORDER_UNBILLED
			//case 'ORDER_SETDRAFT':
			//case 'LINEORDER_INSERT':
			//case 'LINEORDER_MODIFY':
			//case 'LINEORDER_DELETE':

			// Supplier orders
			//case 'ORDER_SUPPLIER_CREATE':
			//case 'ORDER_SUPPLIER_MODIFY':
			case 'ORDER_SUPPLIER_VALIDATE':
				require_once DOL_DOCUMENT_ROOT . '/accountancy/class/accountingjournal.class.php';
				$acc = new AccountingJournal($this->db);
				$amount = $object->total_ht;
				$journal_data = ['OD-' . $object->id . '-VALIDATE' => ['blocks' => [[[
					'doc_date' => dol_now(),
					'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
					'numero_compte' => 211,
					'label_compte' => 'Trade Payables',
					'fk_doc' => $object->id,
					'fk_docdet' => 0,
					'credit' => $amount,
					'debit' => 0,
					'piece_num' => $object->id,
					'doc_type' => 'stock_movement',
					'doc_lim_reglement' => $object->tms,
					'code_journal' => 'OD',
					'label_operation' => isset($object->origin_id) ? 'PO-SM-' . $object->origin_id : 'Stock Mov - Return'
				], [
					'doc_type' => 'stock_movement',
					'piece_num' => $object->id,
					'doc_date' => dol_now(),
					'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
					'doc_lim_reglement' => $object->tms,
					'numero_compte' => 131,
					'label_compte' => 'Merchandise',
					'fk_doc' => $object->id,
					'fk_docdet' => 0,
					'debit' => $amount,
					'credit' => 0,
					'code_journal' => 'OD',
					'label_operation' => isset($object->origin_id) ? 'PO-SM-' . $object->origin_id : 'Stock Mov'
				]]]]];
				$res = $acc->writeIntoBookkeeping($user, $journal_data);
				if ($res < 0) {
					$this->errors[] = "Error while writing to bookkeeping";
				}
				break;
			//case 'ORDER_SUPPLIER_DELETE':
			case 'ORDER_SUPPLIER_APPROVE':
				break;
			case 'ORDER_SUPPLIER_CLASSIFY_BILLED':      // TODO Replace with ORDER_SUPPLIER_BILLED
				require_once DOL_DOCUMENT_ROOT . '/accountancy/class/accountingjournal.class.php';
				$acc = new AccountingJournal($this->db);
				$amount = $object->total_ht;
				$journal_data = ['OD-' . $object->id . '-BILL' => ['blocks' => [[[
					'doc_date' => dol_now(),
					'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
					'numero_compte' => 211,
					'label_compte' => 'Trade Payables',
					'fk_doc' => $object->id,
					'fk_docdet' => 0,
					'debit' => $amount,
					'credit' => 0,
					'piece_num' => $object->id,
					'doc_type' => 'supplier_invoice',
					'doc_lim_reglement' => $object->tms,
					'code_journal' => 'OD',
					'label_operation' => isset($object->origin_id) ? 'PO-BILL-' . $object->origin_id : 'PO-BILL-' . $object->id
				], [
					'doc_type' => 'supplier_invoice',
					'piece_num' => $object->id,
					'doc_date' => dol_now(),
					'doc_ref' => isset($object->origin_id) ? $object->origin_id : $object->id,
					'doc_lim_reglement' => $object->tms,
					'numero_compte' => 111,
					'label_compte' => 'Cash And Cash Equivalents',
					'fk_doc' => $object->id,
					'fk_docdet' => 0,
					'credit' => $amount,
					'debit' => 0,
					'code_journal' => 'OD',
					'label_operation' => isset($object->origin_id) ? 'PO-BILL-' . $object->origin_id : 'PO-BILL-' . $object->id
				]]]]];
				$res = $acc->writeIntoBookkeeping($user, $journal_data);
				if ($res < 0) {
					$this->errors[] = "Error while writing to bookkeeping";
				}
				break;
			//case 'ORDER_SUPPLIER_CLASSIFY_UNBILLED':      // TODO Replace with ORDER_SUPPLIER_UNBILLED
			//case 'ORDER_SUPPLIER_REFUSE':
			//case 'ORDER_SUPPLIER_CANCEL':
			//case 'ORDER_SUPPLIER_SENTBYMAIL':
			//case 'ORDER_SUPPLIER_RECEIVE':
			//case 'LINEORDER_SUPPLIER_DISPATCH':
			//case 'LINEORDER_SUPPLIER_CREATE':
			//case 'LINEORDER_SUPPLIER_MODIFY':
			//case 'LINEORDER_SUPPLIER_DELETE':

			// Proposals
			//case 'PROPAL_CREATE':
			//case 'PROPAL_MODIFY':
			//case 'PROPAL_VALIDATE':
			//case 'PROPAL_SENTBYMAIL':
			//case 'PROPAL_CLASSIFY_BILLED':        // TODO Replace it with PROPAL_BILLED
			//case 'PROPAL_CLASSIFY_UNBILLED':      // TODO Replace it with PROPAL_UNBILLED
			//case 'PROPAL_CLOSE_SIGNED':
			//case 'PROPAL_CLOSE_REFUSED':
			//case 'PROPAL_DELETE':
			//case 'LINEPROPAL_INSERT':
			//case 'LINEPROPAL_MODIFY':
			//case 'LINEPROPAL_DELETE':

			// SupplierProposal
			//case 'SUPPLIER_PROPOSAL_CREATE':
			//case 'SUPPLIER_PROPOSAL_MODIFY':
			//case 'SUPPLIER_PROPOSAL_VALIDATE':
			//case 'SUPPLIER_PROPOSAL_SENTBYMAIL':
			//case 'SUPPLIER_PROPOSAL_CLOSE_SIGNED':
			//case 'SUPPLIER_PROPOSAL_CLOSE_REFUSED':
			//case 'SUPPLIER_PROPOSAL_DELETE':
			//case 'LINESUPPLIER_PROPOSAL_INSERT':
			//case 'LINESUPPLIER_PROPOSAL_MODIFY':
			//case 'LINESUPPLIER_PROPOSAL_DELETE':

			// Contracts
			//case 'CONTRACT_CREATE':
			//case 'CONTRACT_MODIFY':
			//case 'CONTRACT_ACTIVATE':
			//case 'CONTRACT_CANCEL':
			//case 'CONTRACT_CLOSE':
			//case 'CONTRACT_DELETE':
			//case 'LINECONTRACT_INSERT':
			//case 'LINECONTRACT_MODIFY':
			//case 'LINECONTRACT_DELETE':

			// Bills
			// case 'BILL_CREATE':
			//case 'BILL_MODIFY':
			// case 'BILL_VALIDATE':
			//case 'BILL_UNVALIDATE':
			//case 'BILL_SENTBYMAIL':
			// case 'BILL_CANCEL':
			//case 'BILL_DELETE':
			case 'BILL_PAYED':
				global $user;
				if ($object->status == Facture::STATUS_VALIDATED && isModEnabled('accounting')) {
					require_once DOL_DOCUMENT_ROOT . '/accountancy/class/accountingjournal.class.php';
					$acc = new AccountingJournal($this->db);
					$amount = 0;
					foreach ($object->lines as $line) {
						$amount += $line->total_ht;
					}
					if (isset($object->array_options['options_type']) && $object->array_options['options_type'] == "2") {
						$journal_data = ['VT-' . $object->id => ['blocks' => [[[
							'doc_date' => dol_now(),
							'doc_ref' => $object->ref,
							'numero_compte' => 111,
							'label_compte' => 'Cash And Cash Equivalents',
							'fk_doc' => $object->id,
							'fk_docdet' => 0,
							'debit' => abs($amount),
							'credit' => 0,
							'piece_num' => $object->id,
							'doc_type' => 'customer_invoice',
							'doc_lim_reglement' => $object->tms,
							'code_journal' => 'VT',
							'label_operation' => 'Sale: ' . $object->id
						], [
							'doc_type' => 'customer_invoice',
							'piece_num' => $object->id,
							'doc_date' => dol_now(),
							'doc_ref' => $object->ref,
							'doc_lim_reglement' => $object->tms,
							'numero_compte' => 414,
							'label_compte' => 'Income From Rent',
							'fk_doc' => $object->id,
							'fk_docdet' => 0,
							'credit' => $amount,
							'debit' => 0,
							'code_journal' => 'VT',
							'label_operation' =>  'Sale: ' . $object->id
						]]]]];
					} else {
						$journal_data = ['VT-' . $object->id => ['blocks' => [[[
							'doc_date' => dol_now(),
							'doc_ref' => $object->ref,
							'numero_compte' => 111,
							'label_compte' => 'Cash And Cash Equivalents',
							'fk_doc' => $object->id,
							'fk_docdet' => 0,
							'debit' => abs($amount),
							'credit' => 0,
							'piece_num' => $object->id,
							'doc_type' => 'customer_invoice',
							'doc_lim_reglement' => $object->tms,
							'code_journal' => 'VT',
							'label_operation' => 'Sale: ' . $object->id
						], [
							'doc_type' => 'customer_invoice',
							'piece_num' => $object->id,
							'doc_date' => dol_now(),
							'doc_ref' => $object->ref,
							'doc_lim_reglement' => $object->tms,
							'numero_compte' => 413,
							'label_compte' => 'Sale of Merchandise',
							'fk_doc' => $object->id,
							'fk_docdet' => 0,
							'credit' => $amount,
							'debit' => 0,
							'code_journal' => 'VT',
							'label_operation' =>  'Sale: ' . $object->id
						]]]]];
					}
					$res = $acc->writeIntoBookkeeping($user, $journal_data);
					if ($res < 0) {
						$this->errors = $acc->errors;
						return $acc->error;
					}
				}
				return 1;
				break;
			//case 'LINEBILL_INSERT':
			//case 'LINEBILL_MODIFY':
			//case 'LINEBILL_DELETE':

			// Recurring Bills
			//case 'BILLREC_MODIFY':
			//case 'BILLREC_DELETE':
			//case 'BILLREC_AUTOCREATEBILL':
			//case 'LINEBILLREC_MODIFY':
			//case 'LINEBILLREC_DELETE':

			//Supplier Bill
			//case 'BILL_SUPPLIER_CREATE':
			//case 'BILL_SUPPLIER_MODIFY':
			//case 'BILL_SUPPLIER_DELETE':
			//case 'BILL_SUPPLIER_PAYED':
			//case 'BILL_SUPPLIER_UNPAYED':
			//case 'BILL_SUPPLIER_VALIDATE':
			//case 'BILL_SUPPLIER_UNVALIDATE':
			//case 'LINEBILL_SUPPLIER_CREATE':
			//case 'LINEBILL_SUPPLIER_MODIFY':
			//case 'LINEBILL_SUPPLIER_DELETE':

			// Payments
			//case 'PAYMENT_CUSTOMER_CREATE':
			//case 'PAYMENT_SUPPLIER_CREATE':
			//case 'PAYMENT_ADD_TO_BANK':
			//case 'PAYMENT_DELETE':

			// Online
			//case 'PAYMENT_PAYBOX_OK':
			//case 'PAYMENT_PAYPAL_OK':
			//case 'PAYMENT_STRIPE_OK':

			// Donation
			//case 'DON_CREATE':
			//case 'DON_MODIFY':
			//case 'DON_DELETE':

			// Interventions
			//case 'FICHINTER_CREATE':
			//case 'FICHINTER_MODIFY':
			//case 'FICHINTER_VALIDATE':
			//case 'FICHINTER_CLASSIFY_BILLED':         // TODO Replace it with FICHINTER_BILLED
			//case 'FICHINTER_CLASSIFY_UNBILLED':       // TODO Replace it with FICHINTER_UNBILLED
			//case 'FICHINTER_DELETE':
			//case 'LINEFICHINTER_CREATE':
			//case 'LINEFICHINTER_MODIFY':
			//case 'LINEFICHINTER_DELETE':

			// Members
			//case 'MEMBER_CREATE':
			//case 'MEMBER_VALIDATE':
			//case 'MEMBER_SUBSCRIPTION':
			//case 'MEMBER_MODIFY':
			//case 'MEMBER_NEW_PASSWORD':
			//case 'MEMBER_RESILIATE':
			//case 'MEMBER_DELETE':

			// Categories
			//case 'CATEGORY_CREATE':
			//case 'CATEGORY_MODIFY':
			//case 'CATEGORY_DELETE':
			//case 'CATEGORY_SET_MULTILANGS':

			// Projects
			//case 'PROJECT_CREATE':
			//case 'PROJECT_MODIFY':
			//case 'PROJECT_DELETE':

			// Project tasks
			//case 'TASK_CREATE':
			//case 'TASK_MODIFY':
			//case 'TASK_DELETE':

			// Task time spent
			//case 'TASK_TIMESPENT_CREATE':
			//case 'TASK_TIMESPENT_MODIFY':
			//case 'TASK_TIMESPENT_DELETE':
			//case 'PROJECT_ADD_CONTACT':
			//case 'PROJECT_DELETE_CONTACT':
			//case 'PROJECT_DELETE_RESOURCE':

			// Shipping
			//case 'SHIPPING_CREATE':
			//case 'SHIPPING_MODIFY':
			//case 'SHIPPING_VALIDATE':
			//case 'SHIPPING_SENTBYMAIL':
			//case 'SHIPPING_BILLED':
			//case 'SHIPPING_CLOSED':
			//case 'SHIPPING_REOPEN':
			//case 'SHIPPING_DELETE':

			// and more...

			default:
				dol_syslog("Trigger '" . $this->name . "' for action '" . $action . "' launched by " . __FILE__ . ". id=" . $object->id);
				break;
		}

		return 0;
	}
}
