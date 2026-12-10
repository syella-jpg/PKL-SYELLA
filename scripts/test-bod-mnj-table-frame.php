<?php
require_once __DIR__.'/../includes/bod_mnj_input_template.php';
$doc=new DOMDocument();
$doc->loadXML('<office:document-content xmlns:office="'.UPB_O.'" xmlns:table="'.UPB_T.'" xmlns:text="'.UPB_X.'"><office:automatic-styles/><office:body><office:spreadsheet><table:table table:name="BOD MNJ"><table:table-row><table:table-cell/><table:table-cell><text:p>SUMBER DATA DARI FINANCE / BU IND</text:p></table:table-cell></table:table-row><table:table-row><table:table-cell/><table:table-cell><text:p>JAN</text:p></table:table-cell><table:table-cell><text:p>FEB</text:p></table:table-cell></table:table-row><table:table-row><table:table-cell/><table:table-cell><text:p>GB CONTOH</text:p></table:table-cell><table:table-cell office:value-type="float" office:value="1234"><text:p>1,234</text:p></table:table-cell></table:table-row></table:table></office:spreadsheet></office:body></office:document-content>');
normalizeBodMnjInputDocument($doc,'2026-11');$table=upbBjTables($doc)['BOD MNJ'];styleBodMnjInputTable($doc,$table);
$xml=$doc->saveXML();
foreach([!str_contains($xml,'BU IND'),str_contains($xml,'SUMBER DATA DARI FINANCE'),str_contains($xml,'fo:border="0.5pt solid #94a3b8"'),str_contains($xml,'office:value="1234"')] as $pass)if(!$pass)throw new RuntimeException('Synthetic table presentation mismatch');
$rows=$table->getElementsByTagNameNS(UPB_T,'table-row');
if($rows->item(2)->getElementsByTagNameNS(UPB_T,'table-cell')->length!==17)throw new RuntimeException('Blank table cells need a border too');
echo "PASS synthetic Finance label, table grid, blank cell framing and unchanged numeric value. No DB/API.\n";
