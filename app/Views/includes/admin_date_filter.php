<details class="admin-date-advanced" style="flex:1 0 100%;order:2;width:100%;border-top:1px solid #e1e5df;padding-top:12px">
<summary style="cursor:pointer;font-weight:600">Advanced search <?=queryValue('from')||queryValue('until')?' · Date filter applied':''?></summary>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px;margin-top:12px;max-width:520px">
<label><?=esc($dateLabel)?> from<input type="date" name="from" class="form-control" value="<?=esc(queryValue('from'),'attr')?>"></label>
<label><?=esc($dateLabel)?> until<input type="date" name="until" class="form-control" value="<?=esc(queryValue('until'),'attr')?>"></label>
</div><p class="text-danger small mb-0" role="status"></p>
</details>
<script>(()=>{const d=document.currentScript.previousElementSibling,f=d.closest('form'),a=d.querySelector('[name=from]'),b=d.querySelector('[name=until]'),m=d.querySelector('[role=status]');function check(){b.min=a.value;const error=a.value&&b.value&&b.value<a.value?'End date must be on or after start date.':'';b.setCustomValidity(error);m.textContent=error;if(error)d.open=true;}a.addEventListener('change',check);b.addEventListener('change',check);f.addEventListener('invalid',()=>{d.open=true;},true);check();})();</script>