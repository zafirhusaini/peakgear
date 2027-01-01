<!doctype html><html lang="en"><head><meta charset="utf-8"><style>
@page{margin:40pt 28pt}body{font:9pt DejaVu Sans,sans-serif;color:#203c30}h1{font-size:18pt;margin:12pt 0 6pt}p{margin:4pt 0}table{width:100%;table-layout:fixed;border-collapse:collapse;margin-top:12pt}thead{display:table-header-group}th,td{padding:5pt 4pt;border-bottom:1pt solid #dce2d9;vertical-align:top;text-align:left;word-wrap:break-word;overflow-wrap:break-word}th{background:#eaf1e9;font-size:8.5pt}.number{text-align:right}tr{page-break-inside:avoid}
</style></head><body>
<?php if (function_exists('xml_parser_create')): ?><img width="24" height="24" alt="" src="data:image/svg+xml;base64,<?=base64_encode(file_get_contents(FCPATH.'assets/logo/peakgear.svg'))?>"><?php endif ?>
<strong>PeakGear Rent</strong><h1><?=esc($title)?></h1>
<p>Generated <?=esc($timestamp)?> · Administrator: <?=esc($administrator)?></p>
<p><?=number_format(count($rows))?> matching results · <?=esc(implode(' · ',$notes))?></p>
<table><thead><tr><?php foreach($columns as $meta): ?><th class="<?=$meta['type']==='number'?'number':''?>"><?=esc($meta['label'])?></th><?php endforeach ?></tr></thead><tbody>
<?php foreach($rows as $row):
    // Dompdf cannot split an oversized table row; continue long cells on subsequent rows.
    $parts=[]; $lines=1;
    foreach($columns as $key=>$meta) {
        $value=\App\Libraries\ReportEnquiry::display($row[$key]??null,$meta);
        $parts[$key]=mb_str_split($value,120);
        $lines=max($lines,count($parts[$key]));
    }
    for($i=0;$i<$lines;$i++): ?><tr><?php foreach($columns as $key=>$meta): ?><td class="<?=$meta['type']==='number'?'number':''?>"><?=esc($parts[$key][$i]??'')?></td><?php endforeach ?></tr><?php endfor; endforeach ?>
</tbody></table></body></html>
