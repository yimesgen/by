<?php
/* Copyright (C) 2001-2005 Rodolphe Quiedeville <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2022 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2015 Regis Houssin        <regis.houssin@inodbox.com>
 * Copyright (C) 2015-2020 Juanjo Menent	    <jmenent@2byte.es>
 * Copyright (C) 2015      Jean-François Ferry	<jfefe@aternatik.fr>
 * Copyright (C) 2015      Raphaël Doursenaud   <rdoursenaud@gpcsolutions.fr>
 * Copyright (C) 2016      Marcos García        <marcosgdf@gmail.com>
 * Copyright (C) 2019      Nicolas ZABOURI      <info@inovea-conseil.com>
 * Copyright (C) 2020      Tobias Sekan         <tobias.sekan@startmail.com>
 * Copyright (C) 2020      Josep Lluís Amador   <joseplluis@lliuretic.cat>
 * Copyright (C) 2021-2024 Frédéric France		<frederic.france@free.fr>
 * Copyright (C) 2024      Rafael San José      <rsanjose@alxarafe.com>
 * Copyright (C) 2024		MDW							<mdeweerd@users.noreply.github.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file       htdocs/compta/index.php
 *	\ingroup    compta
 *	\brief      Main page of accountancy area
 */



// Load Dolibarr environment
require '../../main.inc.php';
require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';
llxHeader('', "Today's Sales", '', '', 0, 0, '', '', '', '', '');
$result = restrictedArea($user, 'facture');
// format for iso date and get start of day time
$start_of_day =  date('Y-m-d H:i:s', dol_mktime(0, 0, 0, date('m'), date('d'), date('Y')));
// $query = "select * from " . MAIN_DB_PREFIX . "facture where fk_statut in (1,2) and datec < from_unixtime(" . $now . ") and datec > from_unixtime(" . $last24 . ") order by datec desc;";
$query = "select rowid, total_ht, datec from " . MAIN_DB_PREFIX . 'facture where fk_statut in (1, 2) and date_closing > date("' . $start_of_day . '") order by datec desc;';
// echo $query;
$facture = new Facture($db);
$sales = $db->query($query);

$total_sales = 0;
$all = $sales->fetch_all(MYSQLI_ASSOC);
// print_r($all);
print "<h2 class=\"text-lg font-bold mb-2 text-center\">Today's Sales </h2>";
print "<div class='tm-product-list a-striped'>";
print '<div class=""><div class="">Invoice</div><div class="">Items</div><div>Status</div><div>Total Price</div><div>Date Created</div><div>Receipt</div></div>';
foreach ($all as $key => $v) {
	$total_sales += $v['total_ht'];
	$facture->fetch($v['rowid']);
	print "<div><div>".$facture->getNomUrl()."</div>";
	// print "<div><div>" . $facture->ref . "</div>";
	print '<div><div>';
	foreach ($facture->lines as $key => $line) {
		$line->fetch_product();
		print "<div class='a-sm-label' style='text-wrap:nowrap'>" . $line->product->getNomUrl()." => " . $line->qty . "</div><div>" . $line->buy_price_ht . "</div>";
	}
	echo '</div></div>';
	print "<div class='text-center font-bold'>" . ($facture->getLibStatut(0))  . "</div>";
	print "<div>" . $v['total_ht'] . "</div>";
	print "<div>" .  dol_strftime('F d, Y g:i A', $facture->date_creation) . "</div>";
	print "<div><a href=\"". DOL_MAIN_URL_ROOT .'/'.  $facture->last_main_doc . "\">Download</a></div>";
	print "</div>";
}
print '</div>';
print "<div class='border centpercent tableforfield'><div class='tbody'><div class='titlefield tdtop'>Total sales: " . $total_sales . " birr.</div></div></div>";
llxFooter();

$db->close();
