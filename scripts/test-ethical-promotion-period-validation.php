<?php
require __DIR__.'/../includes/raw_actual_period.php';
function verifyPromotion($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
function expectPromotionRejection(callable $fn,string $name){try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException($name.' should be rejected');}
$base=['unit'=>['existing'=>array_fill(0,12,100)],'hna'=>['existing'=>array_fill(0,12,200)],'actual_unit'=>['existing'=>array_fill(0,12,50)],'actual_hna'=>['existing'=>array_fill(0,12,100)]];
foreach([false,true] as $products){
 $old=$base;if($products)$old['_products']=['existing'=>[['name'=>'Dummy product','unit'=>array_fill(0,12,100),'hna'=>array_fill(0,12,200),'actual_unit'=>array_fill(0,12,50),'actual_hna'=>array_fill(0,12,100)]]];
 $new=$old;$new['_promotion']=array_fill(0,12,[null,null]);$new['_promotion'][7]=[1500000,250000];
 verifyPromotion(ethicalTargetPeriodValues($new)===ethicalTargetPeriodValues($old),'Promotion must not enter target comparison');
 assertRawTargetPeriod('2026-08',ethicalTargetPeriodValues($old),ethicalTargetPeriodValues($new));assertRawActualPeriod('2026-08',ethicalActualPeriodValues($old),ethicalActualPeriodValues($new));
 $changed=$new;if($products)$changed['_products']['existing'][0]['unit'][7]=999;else $changed['unit']['existing'][7]=999;
 expectPromotionRejection(fn()=>assertRawTargetPeriod('2026-08',ethicalTargetPeriodValues($old),ethicalTargetPeriodValues($changed)),'Actual target edit');
 $changed=$new;$changed['_promotion'][6]=[999,0];expectPromotionRejection(fn()=>assertRawActualPeriod('2026-08',ethicalActualPeriodValues($new),ethicalActualPeriodValues($changed)),'Historical promotion edit');
}
echo "PASS ETHICAL: August promotion-only edits accepted for product/subtotal payloads and old records without promotion; genuine target edits and other-month promotion edits still rejected. No database or user files.\n";
