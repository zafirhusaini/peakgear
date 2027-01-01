<?php
use App\Libraries\ReportEnquiry;
$url=base_url('management/reports');
$query=http_build_query($params);
$jsonFlags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE;
?>
<main class="page-wrap operations-page report-page">
<header class="admin-heading"><h1>Reports</h1></header>
<form id="report-filters" class="panel enquiry-panel" method="get" action="<?=esc($url)?>" data-manual-filters>
    <div class="enquiry-toolbar">
        <label>Report type<select class="form-select" name="type" id="enquiry-type"><?php foreach($definitions as $key=>$def): ?><option value="<?=esc($key)?>" <?=$type===$key?'selected':''?>><?=esc($def['label'])?></option><?php endforeach ?></select></label>
        <label>Keyword<input class="form-control" type="search" name="q" maxlength="150" value="<?=esc($keyword)?>" placeholder="Search records"></label>
        <div class="enquiry-actions"><button type="submit" class="btn btn-green" id="enquiry-search"><i class="bi bi-search" aria-hidden="true"></i> Search</button><a class="btn btn-outline-green" href="<?=esc($url)?>">Reset</a></div>
    </div>
    <input type="hidden" name="enquiry" id="enquiry-state" value="<?=esc($params['enquiry'],'attr')?>">
    <details class="enquiry-advanced" id="enquiry-advanced" <?=$error?'open':''?>>
        <summary aria-expanded="<?=$error?'true':'false'?>"><i class="bi bi-sliders" aria-hidden="true"></i> Advanced search <span id="enquiry-active" class="enquiry-count" <?=$active?'':'hidden'?>><?=$active?> applied</span></summary>
        <div id="enquiry-controls"></div>
        <noscript><p>Enable JavaScript to configure advanced search. Keyword search remains available.</p></noscript>
    </details>
    <p id="enquiry-message" class="enquiry-message" role="status" hidden></p>
    <?php if($error): ?><p class="text-danger enquiry-message" role="alert"><?=esc($error)?></p><?php endif ?>
</form>
<section class="panel enquiry-results" aria-labelledby="enquiry-heading">
    <div class="enquiry-result-head"><div><h2 id="enquiry-heading"><?=esc($definitions[$type]['label'])?></h2><p class="admin-note"><?=number_format($count)?> matching <?=$count===1?'result':'results'?><?php if($count): ?> · Showing <?=($page-1)*25+1?>–<?=min($page*25,$count)?><?php endif ?></p></div>
    <div class="dropdown"><button class="btn btn-outline-green dropdown-toggle" type="button" id="enquiry-export" data-bs-toggle="dropdown" aria-expanded="false" <?=$count&&!$error?'':'disabled'?>><i class="bi bi-download" aria-hidden="true"></i> Export</button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="enquiry-export">
            <li><a class="dropdown-item" data-enquiry-export href="<?=esc($url.'/pdf?'.$query,'attr')?>"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Download PDF (.pdf)</a></li>
            <li><a class="dropdown-item" data-enquiry-export href="<?=esc($url.'/csv?'.$query,'attr')?>"><i class="bi bi-filetype-csv" aria-hidden="true"></i> Download CSV (.csv)</a></li>
        </ul>
    </div></div>
    <p id="enquiry-export-message" role="status" class="enquiry-message" hidden></p>
    <?php if($rows): ?>
    <div class="table-responsive" tabindex="0" role="region" aria-label="Report results"><table class="table align-middle enquiry-table"><thead><tr><?php foreach($columns as $meta): ?><th scope="col" class="<?=$meta['type']==='number'?'enquiry-numeric':''?>"><?=esc($key==='net_revenue'?'Net revenue (RM)':$meta['label'])?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach($rows as $row): ?><tr><?php foreach($columns as $key=>$meta): ?><td class="<?=$meta['type']==='number'?'enquiry-numeric':''?>"><?php $value=$row[$key]??null; $display=ReportEnquiry::display($value,$meta); if(in_array($key,['status','payment_status','refund_status','equipment_status','collection_status'],true)&&$value!==null): $status=strtolower((string)$value); $tone=in_array($status,['paid','returned','available','succeeded','confirmed'],true)?'positive':(in_array($status,['failed','cancelled','overdue','unavailable','missed'],true)?'negative':'neutral'); ?><span class="report-status report-status-<?=esc($tone)?>"><?=esc(ucwords(str_replace('_',' ',$status)))?></span><?php elseif(in_array($key,['payment_method','adjustment_type'],true)&&$value!==null): ?><?=esc(ucwords(str_replace('_',' ',(string)$value)))?><?php elseif(($meta['kind']??'')==='d'&&is_string($value)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)): ?><?=esc(date('d M Y',strtotime($value)))?><?php else: ?><?=esc($display)?><?php endif ?></td><?php endforeach ?></tr><?php endforeach ?>
    </tbody></table></div>
    <?php else: ?><p class="enquiry-empty"><i class="bi bi-search" aria-hidden="true"></i> <?=$error?'Correct the search settings and try again.':'No matching records. Try changing your search.'?></p><?php endif ?>
    <?php if($count): ?><?=view('includes/pages',compact('page','pages'))?><?php endif ?>
</section>
</main>
<script type="application/json" id="enquiry-config"><?=json_encode(['definitions'=>$definitions,'state'=>$state,'operators'=>ReportEnquiry::OPERATORS,'calculations'=>ReportEnquiry::CALCULATIONS,'periods'=>ReportEnquiry::PERIODS],$jsonFlags)?></script>
<script defer src="<?=esc(base_url('assets/js/report-enquiry.js?v=3'))?>"></script>
<style>
.report-page .enquiry-panel{padding:16px;margin-bottom:16px}.enquiry-toolbar{display:grid;grid-template-columns:minmax(180px,1fr) minmax(200px,2fr) auto;gap:12px;align-items:end}.enquiry-toolbar label,.enquiry-controls label{display:grid;gap:5px;min-width:0;font-size:.85rem;font-weight:600;color:#344d40}.enquiry-actions{display:flex;gap:8px;flex-wrap:wrap}.enquiry-advanced{border-top:1px solid #dce2d9;margin-top:14px;padding-top:12px}.enquiry-advanced summary{cursor:pointer;color:#245b40;font-weight:600;font-size:.9rem;display:list-item;min-height:32px}.enquiry-count{display:inline-block;margin-left:8px;border-radius:20px;background:#edf3ed;color:#245b40;padding:2px 8px;font-size:.75rem}.enquiry-count[hidden],.enquiry-message[hidden],.enquiry-controls [hidden]{display:none!important}.enquiry-message{margin:10px 0 0;font-size:.85rem}.enquiry-controls{display:grid;gap:12px;padding:8px 0 0}.enquiry-controls fieldset{min-width:0;border:0;margin:0;padding:0}.enquiry-controls legend{float:none;width:auto;font-size:.95rem;font-weight:700;margin:0 0 10px}.enquiry-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;align-items:end}.enquiry-group{border-left:2px solid #dce2d9;padding:8px 0 8px 12px;margin:8px 0}.enquiry-condition{display:grid;grid-template-columns:minmax(135px,1.2fr) minmax(115px,1fr) minmax(120px,1.5fr) auto;gap:8px;align-items:end;margin:8px 0}.enquiry-condition .enquiry-values{display:grid;gap:6px}.enquiry-small-actions{display:flex;align-items:end;gap:8px;flex-wrap:wrap;margin:8px 0}.enquiry-checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:7px}.enquiry-checks label{display:flex;gap:8px;align-items:center;font-weight:400;flex-direction:row-reverse;justify-content:flex-end}.enquiry-controls .btn-sm{white-space:normal}.enquiry-result-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}.enquiry-result-head h2{font-size:1.1rem;margin:0 0 4px}.enquiry-result-head p{margin:0}.enquiry-table td{overflow-wrap:anywhere;max-width:340px;vertical-align:middle}.enquiry-table th{white-space:normal;min-width:90px}.enquiry-table .enquiry-numeric{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}.enquiry-empty{text-align:center;padding:36px 12px;color:#52685b}.report-page :focus-visible{outline:2px solid #245b40;outline-offset:2px}.enquiry-controls select,.enquiry-controls input{width:100%;min-width:0}.enquiry-checks input{width:auto}.enquiry-controls .form-control,.enquiry-controls .form-select{font-size:.85rem}.enquiry-controls .enquiry-icon-btn{align-self:end;min-height:38px}.enquiry-results{min-width:0}.enquiry-controls .admin-note{font-size:.8rem;margin:0 0 8px}
.enquiry-filter-picker{display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin:8px 0}.enquiry-filter-picker label{flex:1;max-width:320px;min-width:180px}.enquiry-filter-picker button,.enquiry-legacy-filter button,.enquiry-condition button,.enquiry-period button{min-height:36px}.enquiry-match{max-width:240px;margin-bottom:8px}.enquiry-field-name{display:grid;gap:5px;color:#344d40;font-size:.85rem;align-self:center}.enquiry-field-name span{font-weight:600}.enquiry-field-name strong{font-weight:400;overflow-wrap:anywhere}.enquiry-legacy-filter{display:flex;gap:8px;align-items:end;margin:8px 0}.enquiry-legacy-filter label{flex:1;max-width:320px}.enquiry-period{padding-bottom:10px;border-bottom:1px solid #e4eae5}.enquiry-option-panel{border-top:1px solid #dce2d9;padding:10px 0 0}.enquiry-option-panel summary{min-height:28px}.enquiry-option-content{display:grid;gap:10px;padding:8px 0}.enquiry-option-count{font-weight:400;font-size:.8rem;color:#52685b;margin-left:8px}.enquiry-nested{margin-bottom:8px}.enquiry-nested>.btn{margin-left:12px}.enquiry-filter-picker .btn:disabled{opacity:.55}
@media(max-width:850px){.enquiry-toolbar{grid-template-columns:1fr 1fr}.enquiry-actions{grid-column:1/-1;justify-content:flex-end}.enquiry-condition{grid-template-columns:1fr 1fr}.enquiry-values{grid-column:1/-1}.enquiry-condition>.btn{justify-self:start}}@media(max-width:520px){.enquiry-toolbar,.enquiry-grid,.enquiry-condition{grid-template-columns:1fr}.enquiry-actions{justify-content:stretch}.enquiry-actions>*{flex:1}.enquiry-group{padding-left:8px}.enquiry-result-head{align-items:start}.enquiry-panel{padding:12px!important}.enquiry-filter-picker{display:grid;grid-template-columns:1fr}.enquiry-filter-picker label{max-width:none;min-width:0}.enquiry-filter-picker .btn{justify-self:start}.enquiry-legacy-filter{align-items:end}}

/* Keep business filters readable rather than squeezing every control into one row. */
.report-page .enquiry-controls .enquiry-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 16px;align-items:end}
.report-page .enquiry-controls label{font-size:.85rem;line-height:1.35;gap:7px}
.report-page .enquiry-controls .form-control,.report-page .enquiry-controls .form-select{height:44px;font-size:.9rem;min-width:0}
@media(max-width:1050px){.report-page .enquiry-controls .enquiry-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.report-page .enquiry-controls .enquiry-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.report-page .enquiry-controls .enquiry-grid{grid-template-columns:minmax(0,1fr)}}

.report-page .enquiry-table th{font-size:.75rem;letter-spacing:.025em;vertical-align:middle;line-height:1.4}
.report-page .enquiry-table td{font-size:.875rem;padding:12px 14px;line-height:1.45}
.report-page .enquiry-table th{padding:12px 14px}
.report-page .enquiry-table tbody tr:hover{background:#f5f8f4}
.report-page .enquiry-table td:first-child{font-weight:600}
.report-page .report-status{display:inline-block;padding:3px 9px;border-radius:6px;font-size:.78rem;font-weight:600;white-space:nowrap}
.report-page .report-status-positive{background:#e7f2e9;color:#245b40}
.report-page .report-status-negative{background:#fbeceb;color:#923c36}
.report-page .report-status-neutral{background:#eef0ed;color:#46574c}
</style>
