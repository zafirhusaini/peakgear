<details class="admin-date-advanced">
<summary>Advanced search <?=queryValue('from')||queryValue('until')?' · Date filter applied':''?></summary>
<div class="admin-date-pair">
<label><?=esc($dateLabel)?> from<input type="date" name="from" class="form-control" value="<?=esc(queryValue('from'),'attr')?>"></label>
<label><?=esc($dateLabel)?> until<input type="date" name="until" class="form-control" value="<?=esc(queryValue('until'),'attr')?>"></label>
</div><p class="text-danger small mb-0" role="status"></p>
</details>
<script>(()=>{const d=document.currentScript.previousElementSibling,f=d.closest('form'),a=d.querySelector('[name=from]'),b=d.querySelector('[name=until]'),m=d.querySelector('[role=status]');function check(){b.min=a.value;const error=a.value&&b.value&&b.value<a.value?'End date must be on or after start date.':'';b.setCustomValidity(error);m.textContent=error;if(error)d.open=true;}a.addEventListener('change',check);b.addEventListener('change',check);f.addEventListener('invalid',()=>{d.open=true;},true);check();})();</script>
<style>
.operations-page form.admin-unified-filters .admin-date-pair{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%;max-width:none;margin-top:12px;align-items:end}
.operations-page form.admin-unified-filters .admin-date-pair>label{display:grid;gap:6px;width:100%;min-width:0;max-width:none;margin:0}
.operations-page form.admin-unified-filters .admin-date-pair input{width:100%;min-width:0;margin:0;box-sizing:border-box}
@media(max-width:600px){.operations-page form.admin-unified-filters .admin-date-pair{grid-template-columns:minmax(0,1fr)}}
</style>