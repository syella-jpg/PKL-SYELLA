<?php
/** List template files, rather than every activation of the same file. No archive is deleted. */
function tmBodTemplateHistoryChoices(array $rows,int $year): array {
 usort($rows,static fn($a,$b)=>(int)$b['version']<=>(int)$a['version']);
 $seen=[];$choices=[];
 foreach($rows as $row){
  $design=$row['design_hash']??($row['design_id']??null);$key=is_string($design)&&$design!==''&&$design!=='null'?'upload:'.$design:'builtin';
  if(isset($seen[$key]))continue;$seen[$key]=true;
  if(count($choices)<100)$choices[]=$row;
 }
 if($year===2026&&!isset($seen['builtin']))$choices[]=['version'=>0,'activated_by'=>'Template bawaan','activated_at'=>null,'template_name'=>'Template bawaan 2026','design_id'=>null];
 return $choices;
}
