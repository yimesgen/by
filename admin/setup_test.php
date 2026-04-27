<?php
/* Copyright (C) 2004-2017  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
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
 * \file    by/admin/setup.php
 * \ingroup by
 * \brief   BY setup page.
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include str_replace("..", "", $_SERVER["CONTEXT_DOCUMENT_ROOT"]) . "/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1)) . "/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1)) . "/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1))) . "/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1))) . "/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

// Libraries
require_once DOL_DOCUMENT_ROOT . "/core/lib/admin.lib.php";
require_once '../lib/by.lib.php';
if (isModEnabled('accounting')) {
	require_once DOL_DOCUMENT_ROOT . '/core/class/html.formaccounting.class.php';
}
//require_once "../class/myclass.class.php";

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var HookManager $hookmanager
 * @var Translate $langs
 * @var User $user
 */

// Translations
$langs->loadLangs(array("admin", "by@by"));

// Initialize a technical object to manage hooks of page. Note that conf->hooks_modules contains an array of hook context
/** @var HookManager $hookmanager */
$hookmanager->initHooks(array('bysetup', 'globalsetup'));

// Parameters
$action = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');
$modulepart = GETPOST('modulepart', 'aZ09');	// Used by actions_setmoduleoptions.inc.php

$value = GETPOST('value', 'alpha');
$label = GETPOST('label', 'alpha');
$scandir = GETPOST('scan_dir', 'alpha');
$type = 'myobject';

$error = 0;
$setupnotempty = 0;

// Access control
if (!$user->admin) {
	accessforbidden();
}


// Set this to 1 to use the factory to manage constants. Warning, the generated module will be compatible with version v15+ only
$useFormSetup = 1;

if (!class_exists('FormSetup')) {
	require_once DOL_DOCUMENT_ROOT . '/core/class/html.formsetup.class.php';
}
$formSetup = new FormSetup($db);

// Access control
if (!$user->admin) {
	accessforbidden();
}


$help_url = '';
$title = "BYSetup";

llxHeader('', $langs->trans($title), $help_url, '', 0, 0, '', '', '', 'mod-by page-admin');

if (isModEnabled('accounting')) {
	$formaccounting = new FormAccounting($db);
} else {
	$formaccounting = null;
}


// Subheader
$linkback = '<a href="' . ($backtopage ? $backtopage : DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1') . '">' . img_picto($langs->trans("BackToModuleList"), 'back', 'class="pictofixedwidth"') . '<span class="hideonsmartphone">' . $langs->trans("BackToModuleList") . '</span></a>';

print load_fiche_titre($langs->trans($title), $linkback, 'title_setup');

// Configuration header
$head = byAdminPrepareHead();
print dol_get_fiche_head($head, 'settings', $langs->trans($title), -1, "by@by");

// Setup page goes here
echo '<span class="opacitymedium">' . $langs->trans("BYSetupPage") . '</span><br><br>';


/*if ($action == 'edit') {
 print $formSetup->generateOutput(true);
 print '<br>';
 } elseif (!empty($formSetup->items)) {
 print $formSetup->generateOutput();
 print '<div class="tabsAction">';
 print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?action=edit&token='.newToken().'">'.$langs->trans("Modify").'</a>';
 print '</div>';
 }
 */
/**
 * TODO: List of module parameters we need settings for.
 * - Cash account number/name.
 * - Equity account number/name.
 * - Merchandise Inventory acc no/name.
 * - Cost of goods sold acc no/name.
 * - List of group names to restrict permissions. (e.g. 'Owner')
 * - Use percentage of price in invoice line item to reduce inventory balance.
 * - Percentage to use.
 * - Transaction label prefix to use for:
 * 		- supplier order validation
 * 		- supplier order classification as billed.
 * 		- when a bill is payed.
 * 		- retail stock movement sale on pos
 * 		- wholesale stock movment using other invoicing mechanisms.
 */


$acct_list = array(
	'BY_CASH_ACCT',
	'BY_CAPITAL_ACCT',
	'BY_INVENTORY_ACCT',
	'BY_COGS_ACCT',
	'BY_SALES_ACCT'
);


$formSetup = new FormSetup($db);
foreach ($acct_list as $key) {
	if($formaccounting instanceof FormAccounting)
		{

			$item = $formaccounting->select_account(getDolGlobalString($key), $key, 1, array(), 1, 1);
			}else{
		print '<input type="text" size="20" id="' . $key . '" name="' . $key . '" value="' . getDolGlobalString($key) . '">';
			}
}
// $item->helpText = 'Account to use for tracking cash.';

$item = $formSetup->newItem('BY_PARAM_CAPITAL_ACCT');
$item->setAsSelectBankAccount();
// $item->helpText = 'Account to use for tracking capital.';

$item = $formSetup->newItem('BY_PARAM_INVENTORY_ACCT');
$item->setAsSelectBankAccount();
// $item->helpText = 'Account to use for tracking inventory.';

$item = $formSetup->newItem('BY_PARAM_COGS_ACCT');
$item->setAsSelectBankAccount();
// $item->helpText = 'Account to use for tracking cost of goods sold.';

$TOwnerNames = array('owner' => 'Owner', 'manager' => 'Managers');
$formSetup->newItem('BY_PARAM_OWNER_GROUP')->setAsSelect($TOwnerNames);

$formSetup->newItem('BY_PARAM_USE_PERCENTAGE_FOR_COGS_ESTIMATE')->setAsYesNo();

$formSetup->newItem('BY_PARAM_USE_PERCENTAGE_FOR_COGS_ESTIMATE_VALUE')->setAsNumber(0, 100, 1);

$formSetup->newItem('BY_PARAM_SUPPLIER_ORDER_VALIDATION_PREFIX')->setAsString();
$formSetup->newItem('BY_PARAM_SUPPLIER_ORDER_BILLED_PREFIX')->setAsString();
$formSetup->newItem('BY_PARAM_SUPPLIER_BILL_PAYED_PREFIX')->setAsString();

$formSetup->newItem('BY_PARAM_SM_RETAIL')->setAsString();
$formSetup->newItem('BY_PARAM_SM_WHOLESALE')->setAsString();

print($formSetup->generateOutput(true));
