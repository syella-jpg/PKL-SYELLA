<?php
/** Geometry is in a 960 x 540 canvas, independent of uploaded design pixels. */
function validateTmBodLayoutSections($sections): array {
 if(!is_array($sections))throw new InvalidArgumentException('Bagian tata letak tidak valid.');
 $out=[];
 foreach($sections as $key=>$section){
  if(!in_array($key,['cover','analysis','manufacturing-support','marketing-sales','closing'],true)||!is_array($section))throw new InvalidArgumentException('Bagian template tidak dikenal.');
  if(!is_int($section['page']??null)||$section['page']<0||$section['page']>11||!is_array($section['boxes']??null)||!array_is_list($section['boxes'])||count($section['boxes'])!==3)throw new InvalidArgumentException('Slide dan kotak teks template tidak valid.');
  $boxes=[];
  foreach($section['boxes'] as $b){
   if(!is_array($b))throw new InvalidArgumentException('Kotak teks tidak valid.');
   foreach(['x','y','width','height','size'] as $axis)if(!is_int($b[$axis]??null))throw new InvalidArgumentException('Posisi dan ukuran teks harus bilangan bulat.');
   if($b['x']<0||$b['y']<0||$b['width']<20||$b['height']<20||$b['x']+$b['width']>960||$b['y']+$b['height']>540||$b['size']<10||$b['size']>42)throw new InvalidArgumentException('Kotak teks melewati batas slide.');
   if(!is_string($b['color']??null)||!preg_match('/^#[a-fA-F0-9]{6}$/',$b['color'])||!in_array($b['align']??null,['left','center','right'],true)||!is_string($b['text']??null)||mb_strlen($b['text'])>300)throw new InvalidArgumentException('Warna, perataan, atau teks template tidak valid.');
   if(isset($b['enabled'])&&!is_bool($b['enabled']))throw new InvalidArgumentException('Status kotak teks tidak valid.');
   $boxes[]=array_intersect_key($b,array_flip(['x','y','width','height','size','color','align','text','enabled']));
  }
  $out[$key]=['page'=>$section['page'],'boxes'=>$boxes];
  if(isset($section['images'])){
   if(!is_array($section['images'])||!array_is_list($section['images'])||count($section['images'])>5)throw new InvalidArgumentException('Maksimal 5 gambar per bagian.');
   $images=[];
   foreach($section['images'] as $image){
    if(!is_array($image))throw new InvalidArgumentException('Gambar template tidak valid.');
    foreach(['x','y','width','height'] as $axis)if(!is_int($image[$axis]??null))throw new InvalidArgumentException('Posisi gambar tidak valid.');
    if($image['x']<0||$image['y']<0||$image['width']<20||$image['height']<20||$image['x']+$image['width']>960||$image['y']+$image['height']>540)throw new InvalidArgumentException('Gambar melewati batas slide.');
    $data=$image['data']??null;if(!is_string($data)||strlen($data)>1400000||($data!==''&&!str_starts_with($data,'data:image/png;base64,')))throw new InvalidArgumentException('Gambar template harus PNG dan maksimal 1 MB.');
    if($data===''){$images[]=array_intersect_key($image,array_flip(['x','y','width','height','data']));continue;}
    $bytes=base64_decode(substr($data,22),true);$info=$bytes===false?false:@getimagesizefromstring($bytes);
    if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]>960||$info[1]>540)throw new InvalidArgumentException('Gambar template tidak valid.');
    $images[]=array_intersect_key($image,array_flip(['x','y','width','height','data']));
   }
   $out[$key]['images']=$images;
  }
 }
 $total=0;foreach($out as $section)foreach($section['images']??[] as $image)$total+=strlen($image['data']);
 if($total>4*1024*1024)throw new InvalidArgumentException('Total gambar template maksimal 4 MB.');
 return $out;
}
function tmBodLayoutPart(?array $design,string $type): ?array {
 return $design['sections'][in_array($type,['cover','manufacturing-support','marketing-sales','closing'],true)?$type:'analysis']??null;
}
/** Place analysis content images in the empty image slots of the active template. */
function tmBodAnalysisImagePlacements($sources,?array $part): array {
 if($sources===null||$sources===[])return [];
 if(!is_array($sources)||!array_is_list($sources)||count($sources)>20)throw new InvalidArgumentException('Gambar analisis tidak valid.');
 $slots=array_values(array_filter($part['images']??[],static fn($image)=>$image['data']===''));
 if(!$slots)throw new InvalidArgumentException('Kotak gambar template berubah. Muat ulang presentasi.');
 $out=[];$total=0;
 foreach($sources as $i=>$data){
  if(!is_string($data)||strlen($data)>3000000||!preg_match('/^data:image\/(png|jpeg);base64,/',$data))throw new InvalidArgumentException('Gambar analisis tidak valid.');
  $total+=strlen($data);if($total>12000000)throw new InvalidArgumentException('Total gambar analisis terlalu besar.');
  $bytes=base64_decode(explode(',',$data,2)[1],true);$info=$bytes===false?false:@getimagesizefromstring($bytes);
  if(!$info||!in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true)||$info[0]*$info[1]>40000000)throw new InvalidArgumentException('Isi gambar analisis tidak valid.');
  $slot=$slots[min($i,count($slots)-1)];$overflow=$i>=count($slots)-1;$count=$overflow?count($sources)-count($slots)+1:1;$position=$overflow?$i-count($slots)+1:0;
  $out[]=['contain'=>true,'data'=>$data,'x'=>$slot['x'],'y'=>$slot['y']+$slot['height']*$position/$count,'width'=>$slot['width'],'height'=>$slot['height']/$count];
 }return $out;
}
