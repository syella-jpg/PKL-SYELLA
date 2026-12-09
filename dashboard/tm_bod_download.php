<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('tm_bod_download');
// Support the local file:// login and viewer using the PHP API server.
$origin=$_SERVER['HTTP_ORIGIN']??'';
if(in_array($origin,['null','http://127.0.0.1:8000','http://localhost:8000'],true)){
    header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');header('Access-Control-Allow-Methods: POST, OPTIONS');
}
if(($_SERVER['REQUEST_METHOD']??'')==='OPTIONS'){http_response_code(204);exit;}
require_once __DIR__.'/../includes/tm_bod_layout.php';
// One analysis per slide; retain the corporate master, logo, and background.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
$temp = null;
$designConnection = null;
try {
    $input = json_decode(file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
    $format=$input['format']??'odp';
    if(!in_array($format,['odp','pdf'],true))throw new InvalidArgumentException('Pilih format ODP atau PDF.');
    $slides = $input['slides'] ?? null;
    if (!is_array($slides) || !array_is_list($slides) || count($slides) < 1 || count($slides) > 200) throw new InvalidArgumentException('Diperlukan 1 sampai 200 slide analisis.');
    $backgrounds=null;$annualDesign=null;
    if(isset($input['year'])) {
        require_once __DIR__.'/../includes/database.php';
        require_once __DIR__.'/../includes/tm_bod_annual.php';
        require_once __DIR__.'/../includes/tm_bod_design.php';
        $designYear=filter_var($input['year'],FILTER_VALIDATE_INT);
        if(!$designYear||$designYear<2026||$designYear>2100)throw new InvalidArgumentException('Tahun desain tidak valid.');
        $designConnection=openReportConnection();ensureTmBodAnnual($designConnection);
        $annualTemplate=tmBodActiveTemplate($designConnection,$designYear);
        $backgrounds=tmBodBackgrounds($designConnection,$annualTemplate,$designYear);$annualDesign=$annualTemplate['design']??null;
        if(($input['designId']??null)!==($backgrounds['uploadId']??null))throw new InvalidArgumentException('Desain aktif telah berubah. Muat ulang halaman sebelum mengunduh.');
    }
    $temp = tempnam(sys_get_temp_dir(), 'tm-bod-');
    if (!$temp || !copy(__DIR__ . '/assets/tm-bod/analysis-template.odp', $temp)) throw new RuntimeException('Template tidak tersedia.');
    $zip = new ZipArchive();
    if ($zip->open($temp) !== true) throw new RuntimeException('Template gagal dibuka.');
    $doc = new DOMDocument();
    if (!$doc->loadXML($zip->getFromName('content.xml'), LIBXML_NONET)) throw new RuntimeException('Template tidak valid.');
    $xp = new DOMXPath($doc);
    $xp->registerNamespace('draw', 'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0');
    $xp->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
    $xp->registerNamespace('office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
    $xp->registerNamespace('style', 'urn:oasis:names:tc:opendocument:xmlns:style:1.0');
    $presentation = $xp->query('//office:body/office:presentation')->item(0);
    $base = $xp->query('./draw:page', $presentation)->item(0);
    $styles = $xp->query('//office:automatic-styles')->item(0);
    $manifest = new DOMDocument();
    if (!$manifest->loadXML($zip->getFromName('META-INF/manifest.xml'), LIBXML_NONET)) throw new RuntimeException('Manifest template tidak valid.');
    if (!$base || !$styles) throw new RuntimeException('Template slide analisis tidak valid.');
    $putDesignBackground = static function ($page,string $data,int $index,?array $geometry=null) use ($doc,$zip,$manifest): void {
        if(!preg_match('/^data:image\/(png|jpeg);base64,/',$data))throw new InvalidArgumentException('Background tidak valid.');
        $bytes=base64_decode(explode(',',$data,2)[1],true);$info=$bytes===false?false:@getimagesizefromstring($bytes);if(!$info||!in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true))throw new InvalidArgumentException('Gambar background tidak valid.');
        $path='Pictures/AnnualDesign-'.$index.($info[2]===IMAGETYPE_JPEG?'.jpg':'.png');$zip->addFromString($path,$bytes);
        $frame=$doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0','draw:frame');
        foreach(['x'=>'0cm','y'=>'0cm','width'=>'25.4cm','height'=>'14.288cm'] as $key=>$value)$frame->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0','svg:'.$key,$value);
        if($geometry['contain']??false){$scale=min($geometry['width']/$info[0],$geometry['height']/$info[1]);$width=$info[0]*$scale;$height=$info[1]*$scale;$geometry['x']+=($geometry['width']-$width)/2;$geometry['y']+=($geometry['height']-$height)/2;$geometry['width']=$width;$geometry['height']=$height;}
        if($geometry)foreach(['x','y','width','height'] as $axis)$frame->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0','svg:'.$axis,($geometry[$axis]*25.4/960).'cm');
        $image=$doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0','draw:image');
        $image->setAttributeNS('http://www.w3.org/1999/xlink','xlink:href',$path);$image->setAttributeNS('http://www.w3.org/1999/xlink','xlink:type','simple');$frame->appendChild($image);if($geometry)$page->appendChild($frame);else $page->insertBefore($frame,$page->firstChild);
        $entry=$manifest->createElementNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0','manifest:file-entry');$entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0','manifest:full-path',$path);$entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0','manifest:media-type',$info[2]===IMAGETYPE_JPEG?'image/jpeg':'image/png');$manifest->documentElement->appendChild($entry);
    };
    foreach ($slides as $i => $slide) {
        $dividerAssets = ['manufacturing-support' => 'ManufacturingSupport', 'marketing-sales' => 'MarketingSales'];
        $dividerType = $slide['type'] ?? '';
        $layoutPart=isset($annualDesign['sections'])?tmBodLayoutPart($annualDesign,(string)$dividerType):null;
        if(!$layoutPart && $backgrounds && is_string($dividerType) && isset($dividerAssets[$dividerType])) {
            $page=$base->cloneNode(false);$page->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0','draw:name',$dividerType.'-'.($i+1));
            $putDesignBackground($page,$backgrounds[$dividerType]??$backgrounds['analysis'],$i);$presentation->appendChild($page);continue;
        }
        if (!$layoutPart && is_string($dividerType) && isset($dividerAssets[$dividerType])) {
            $page = $base->cloneNode(false);
            $page->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:name', $dividerType . '-' . ($i + 1));
            $page->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:master-page-name', 'Default_20_16');
            $frame = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:frame');
            foreach (['x'=>'0cm', 'y'=>'0cm', 'width'=>'25.4cm', 'height'=>'14.288cm'] as $key => $value) {
                $frame->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0', 'svg:' . $key, $value);
            }
            $picture = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:image');
            $imagePath = 'Pictures/' . $dividerAssets[$dividerType] . '.png';
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', $imagePath);
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:type', 'simple');
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:show', 'embed');
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:actuate', 'onLoad');
            $frame->appendChild($picture);
            $page->appendChild($frame);
            $presentation->appendChild($page);
            if (!$zip->addFile(__DIR__ . '/assets/tm-bod/' . $dividerType . '.png', $imagePath)) throw new RuntimeException('Gambar pembatas presentasi tidak tersedia.');
            $entry = $manifest->createElementNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:file-entry');
            $entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:full-path', $imagePath);
            $entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:media-type', 'image/png');
            $manifest->documentElement->appendChild($entry);
            continue;
        }
        $values = $slide['fields'] ?? null;
        $sizes = $slide['fontSizes'] ?? null;
        if (!is_array($values) || !array_is_list($values) || count($values) !== 3 || !is_array($sizes) || !array_is_list($sizes) || count($sizes) !== 3) {
            throw new InvalidArgumentException('Setiap slide memerlukan judul, subjudul, isi, dan ukuran teks.');
        }
        $page = $base->cloneNode(true);
        $page->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:name', 'analysis-' . ($i + 1));
        $isCover = ($slide['type'] ?? '') === 'cover';
        if ($isCover) {
            if ($i !== 0) throw new InvalidArgumentException('Cover harus menjadi slide pertama.');
            $page->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:master-page-name', 'Blank_20_Slide');
            $frames = $xp->query('./draw:frame', $page);
            foreach ([[40,164,500,60],[40,218,500,60],[40,324,500,40]] as $k => $geometry) {
                foreach (['x','y','width','height'] as $axis => $attribute) {
                    $frames->item($k)->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0', 'svg:' . $attribute, ($geometry[$axis] * 25.4 / 960) . 'cm');
                }
            }
        }
        if($backgrounds)$putDesignBackground($page,$backgrounds[$dividerType]??$backgrounds[$isCover?'cover':'analysis'],$i);
        $presentation->appendChild($page);
        $boxes = $xp->query('./draw:frame/draw:text-box', $page);
        foreach ($values as $k => $value) {
            if (!is_string($value) || strlen($value) > 12000) throw new InvalidArgumentException('Teks slide terlalu panjang atau tidak valid.');
            $size = $sizes[$k];
            if (!is_int($size) || $size < 10 || $size > 42) throw new InvalidArgumentException('Ukuran teks slide tidak valid.');
            $geometry=$layoutPart['boxes'][$k]??null;
            if(($geometry['enabled']??true)===false){$frame=$boxes->item($k)->parentNode;$page->removeChild($frame);continue;}
            if($geometry){
                $frame=$boxes->item($k)->parentNode;
                foreach(['x','y','width','height'] as $axis)$frame->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0','svg:'.$axis,($geometry[$axis]*25.4/960).'cm');
            }
            $styleName = 'AnalysisText' . $i . '_' . $k;
            $style = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0', 'style:style');
            $style->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0', 'style:name', $styleName);
            $style->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0', 'style:family', 'paragraph');
            $style->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0', 'style:parent-style-name', ['AnalysisTitle', 'AnalysisSubtitle', 'AnalysisBody'][$k]);
            $properties = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0', 'style:text-properties');
            $properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0', 'fo:font-size', ($size * 0.75) . 'pt');
            $properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0', 'fo:font-family', 'Arial');
            $properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0', 'fo:font-weight', $k < 2 ? 'bold' : 'normal');
            if($geometry)$properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0','fo:color',$geometry['color']);
            elseif($annualDesign)$properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0','fo:color',$annualDesign[$isCover?'coverColor':'analysisColor']);
            elseif ($isCover) $properties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0', 'fo:color', '#ffffff');
            if($geometry){$paragraphProperties=$doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0','style:paragraph-properties');$paragraphProperties->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0','fo:text-align',$geometry['align']);$style->appendChild($paragraphProperties);}
            $style->appendChild($properties);
            $styles->appendChild($style);
            $box = $boxes->item($k);
            while ($box->firstChild) $box->removeChild($box->firstChild);
            foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $value)) as $line) {
                $paragraph = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:text:1.0', 'text:p');
                $paragraph->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:text:1.0', 'text:style-name', $styleName);
                $box->appendChild($paragraph);
                foreach (preg_split('/( +)/u', $line, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
                    if ($part !== '' && $part[0] === ' ') {
                        $space = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:text:1.0', 'text:s');
                        $space->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:text:1.0', 'text:c', (string)strlen($part));
                        $paragraph->appendChild($space);
                    } else $paragraph->appendChild($doc->createTextNode($part));
                }
            }
        }
        $bodyImage = (($layoutPart['boxes'][2]['enabled']??true)===false)?'':($slide['bodyImage']??'');
        if (!is_string($bodyImage)) throw new InvalidArgumentException('Gambar slide tidak valid.');
        if ($bodyImage !== '') {
            if (strlen($bodyImage) > 3000000 || !str_starts_with($bodyImage, 'data:image/png;base64,')) throw new InvalidArgumentException('Gambar slide terlalu besar atau tidak valid.');
            $imageBytes = base64_decode(substr($bodyImage, 22), true);
            $info = $imageBytes === false ? false : @getimagesizefromstring($imageBytes);
            if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] !== 1640 || $info[1] !== 620) throw new InvalidArgumentException('Ukuran gambar slide tidak valid.');
            $imagePath = 'Pictures/Analysis-' . ($i + 1) . '.png';
            $zip->addFromString($imagePath, $imageBytes);
            $bodyFrame = $boxes->item(2)->parentNode;
            $frame = $bodyFrame->cloneNode(false);
            $frame->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:name', 'FormattedAnalysis-' . ($i + 1));
            $picture = $doc->createElementNS('urn:oasis:names:tc:opendocument:xmlns:drawing:1.0', 'draw:image');
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', $imagePath);
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:type', 'simple');
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:show', 'embed');
            $picture->setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:actuate', 'onLoad');
            $frame->appendChild($picture);
            $page->replaceChild($frame, $bodyFrame);
            $entry = $manifest->createElementNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:file-entry');
            $entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:full-path', $imagePath);
            $entry->setAttributeNS('urn:oasis:names:tc:opendocument:xmlns:manifest:1.0', 'manifest:media-type', 'image/png');
            $manifest->documentElement->appendChild($entry);
        }
        foreach(tmBodAnalysisImagePlacements($slide['analysisImages']??[],$layoutPart) as $imageIndex=>$item)$putDesignBackground($page,$item['data'],20000+$i*20+$imageIndex,$item);
        foreach(($layoutPart['images']??[]) as $imageIndex=>$item)if($item['data']!=='')$putDesignBackground($page,$item['data'],10000+$i*5+$imageIndex,$item);
    }
    $presentation->removeChild($base);
    $zip->addFromString('content.xml', $doc->saveXML());
    $zip->addFromString('META-INF/manifest.xml', $manifest->saveXML());
    $zip->close();
    if($format==='pdf'){
        require_once __DIR__.'/../includes/tm_bod_pdf.php';
        $pdf=tmBodPresentationPdf($temp);
        header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="TM-BOD.pdf"');header('Cache-Control: no-store');
        echo $pdf;
    }else{
    header('Content-Type: application/vnd.oasis.opendocument.presentation');
    header('Content-Disposition: attachment; filename="TM-BOD.odp"');
    header('Cache-Control: no-store');
    readfile($temp);
    }
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException || $e instanceof JsonException ? 400 : 500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => $e->getMessage()]);
} finally {
    if ($designConnection) $designConnection->close();
    if ($temp && is_file($temp)) unlink($temp);
}
