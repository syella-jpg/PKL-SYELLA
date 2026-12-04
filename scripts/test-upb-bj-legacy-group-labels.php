<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
function legacyGroupCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
function legacyGroupTable(?string $declared,?string $subtotal):DOMElement{
 $doc=new DOMDocument();$table=$doc->createElementNS(UPB_T,'table:table');$doc->appendChild($table);
 for($r=1;$r<=6;$r++)upbBjGroupRow($table);
 $row=upbBjGroupRow($table);upbBjGroupCell($row,1,1);if($declared!==null)upbBjGroupCell($row,2,$declared);upbBjGroupCell($row,4,'0007','UPBGroupInput',true);upbBjGroupCell($row,6,'PRODUK UJI');upbBjGroupCell($row,9,125);
 if($subtotal!==null){$row=upbBjGroupRow($table);upbBjGroupCell($row,1,$subtotal);}
 foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $label){$row=upbBjGroupRow($table);upbBjGroupCell($row,6,$label);upbBjGroupCell($row,9,125);}
 return $table;
}
foreach(['1','01','1.0','GB1','GB 1','GB.1',"GB\u{00a0}1"]as $label){$records=upbBjGroupRecords(legacyGroupTable($label,null));legacyGroupCheck(count($records['GB1'])===1,'Legacy declared GB '.$label);legacyGroupCheck($records['GB1'][0][2]==='0007','Code retained');}
foreach(['Sub Total GB 1, Sub Kel. Barang FARMA','Sub Total GB GB1, Sub Kel. Barang FARMA','Subtotal GB 1, Sub Kel Barang FARMA',"Sub Total GB\u{00a0}1, Sub Kel. Barang FARMA"]as $label){$records=upbBjGroupRecords(legacyGroupTable(null,$label));legacyGroupCheck(count($records['GB1'])===1,'Infer group from old subtotal: '.$label);legacyGroupCheck($records['GB1'][0][1]==='FARMA','Subcategory inferred');}
try{upbBjGroupRecords(legacyGroupTable('UNKNOWN',null));throw new LogicException('Unknown group silently accepted');}catch(InvalidArgumentException $expected){}
echo "PASS numeric/spaced/NBSP GB labels, subtotal inference, code preservation, footer exclusion and unknown-group rejection. Synthetic XML only.\n";
