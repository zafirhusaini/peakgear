(() => {
    'use strict';
    const config=JSON.parse(document.getElementById('enquiry-config').textContent);
    const form=document.getElementById('report-filters'), type=form.elements.type;
    const root=document.getElementById('enquiry-controls'), details=document.getElementById('enquiry-advanced');
    const message=document.getElementById('enquiry-message'), hidden=document.getElementById('enquiry-state');
    root.className='enquiry-controls';
    const presets={
        rentals:['pickup_date',['status','payment_status'],'total_amount','status','net_revenue'],
        inventory:['',['category','equipment_status'],'available_stock','category','available_stock'],
        adjustments:['created_at',['category','adjustment_type'],'quantity','adjustment_type','quantity'],
        payments:['paid_at',['payment_status','payment_method'],'amount','payment_method','amount'],
        items:['pickup_date',['category','status'],'quantity','category','subtotal'],
        customers:['created_at',[],'booking_count','','booking_count'],
        refunds:['created_at',['refund_status','payment_method'],'refund_amount','refund_status','refund_amount']
    };
    const el=(tag,attrs={},...children)=>{const n=document.createElement(tag);for(const [k,v] of Object.entries(attrs))n.setAttribute(k,v);n.append(...children);return n;};
    const dirty=()=>{message.hidden=false;message.textContent='Select Search to apply your changes. Exports use the applied filters.';};
    const initial=()=>({period:'all',context:{},conditions:{match:'all',children:[]},mode:'rows',sort:[]});
    let state={...initial(),...config.state};
    let controls={};
    const label=(name,node)=>el('label',{},name,node);
    function select(name,options,value,change){
        const n=el('select',{class:'form-select'});
        for(const [k,v] of Object.entries(options))n.add(new Option(v,k));
        if(Object.hasOwn(options,value))n.value=value;
        n.addEventListener('change',()=>{change(n.value);dirty();});
        return label(name,n);
    }
    function input(name,value,kind,attrs={}){
        const n=el('input',{class:'form-control',type:kind,...attrs});n.value=value??'';
        n.addEventListener('input',()=>{n.setCustomValidity('');dirty();});
        controls[name]=n;return label(name,n);
    }
    function render(){
        const [date,enums,num,group,total]=presets[type.value], fields=config.definitions[type.value].fields;
        controls={};
        const grid=el('div',{class:'enquiry-grid'});
        if(date){
            grid.append(select('Reporting period',config.periods,state.period,v=>{capture();state.period=v;render();}));
            if(state.period==='custom')grid.append(input('Start date',state.from,'date',{required:'required'}),input('End date',state.until,'date',{required:'required'}));
        }
        for(const k of enums)grid.append(select(fields[k].label,{'':'All',...Object.fromEntries(fields[k].options.map(v=>[v,v.replaceAll('_',' ')]))},state.context?.[k],v=>{state.context[k]=v;}));
        const conditions=state.conditions?.children||[];
        const min=conditions.find(c=>c.field===num&&c.op==='gte')?.value;
        const max=conditions.find(c=>c.field===num&&c.op==='lte')?.value;
        grid.append(input('Minimum '+fields[num].label,min,'number',{step:'any',min:'0'}),input('Maximum '+fields[num].label,max,'number',{step:'any',min:'0'}));
        const summary=state.mode==='summary'?(state.groups?.length?'group':'total'):'rows';
        grid.append(select('Show',{rows:'Individual records',total:'Overall summary',...(group?{group:'Summary by '+fields[group].label.toLowerCase()}:{})},summary,v=>{capture();state.mode=v==='rows'?'rows':'summary';state.groups=v==='group'?[group]:[];state.sort=[];render();}));
        if(state.mode!=='summary')grid.append(select('Sort by',{'':'Default order',desc:fields[num].label+' — highest first',asc:fields[num].label+' — lowest first'},state.sort?.[0]?.dir,v=>{state.sort=v?[{field:num,dir:v}]:[];}));
        root.replaceChildren(grid);
    }
    function capture(){
        const [date,enums,num,group,total]=presets[type.value], fields=config.definitions[type.value].fields;
        const next={period:date?state.period:'all',dateField:date,context:{},conditions:{match:'all',children:[]},mode:state.mode==='summary'?'summary':'rows',sort:state.sort||[]};
        for(const k of enums)if(state.context?.[k])next.context[k]=state.context[k];
        if(next.period==='custom'){next.from=controls['Start date']?.value||'';next.until=controls['End date']?.value||'';}
        for(const [prefix,op] of [['Minimum ','gte'],['Maximum ','lte']]){
            const value=controls[prefix+fields[num].label]?.value;
            if(value!==undefined&&value!=='')next.conditions.children.push({field:num,op,value});
        }
        if(next.mode==='summary'){next.groups=state.groups?.includes(group)&&group?[group]:[];next.calcs=[{fn:'count'},{fn:'sum',field:total}];next.sort=[];}
        state=next;
    }
    details.addEventListener('toggle',()=>details.querySelector('summary').setAttribute('aria-expanded',String(details.open)));
    type.addEventListener('change',()=>{state=initial();form.elements.q.value='';render();dirty();});
    form.elements.q.addEventListener('input',dirty);
    render();
    form.addEventListener('invalid',()=>{details.open=true;},true);
    form.addEventListener('submit',e=>{
        capture();
        const [,,num]=presets[type.value], label=config.definitions[type.value].fields[num].label;
        const min=controls['Minimum '+label],max=controls['Maximum '+label],from=controls['Start date'],until=controls['End date'];
        let invalid=null;
        if(from&&until&&from.value>until.value){until.setCustomValidity('End date must be on or after start date.');invalid=until;}
        else if(min.value!==''&&max.value!==''&&Number(min.value)>Number(max.value)){max.setCustomValidity('Maximum must be at least the minimum.');invalid=max;}
        if(invalid){e.preventDefault();details.open=true;invalid.focus();invalid.reportValidity();return;}
        hidden.value=JSON.stringify(state);
        message.hidden=false;message.textContent='Searching…';
    });
    const exportButton=document.getElementById('enquiry-export'), exportMessage=document.getElementById('enquiry-export-message');
    document.querySelectorAll('[data-enquiry-export]').forEach(link=>link.addEventListener('click',async e=>{
        e.preventDefault(); if(exportButton.disabled)return;
        exportButton.disabled=true;exportMessage.hidden=false;exportMessage.textContent='Preparing download…';
        try {
            const response=await fetch(link.href,{credentials:'same-origin',cache:'no-store'});
            if(!response.ok) throw new Error(response.status===422?await response.text():'Download failed. Check your access and try again.');
            const disposition=response.headers.get('content-disposition')||'';
            if(!disposition.includes('attachment')) throw new Error('Download unavailable. Sign in again and retry.');
            const blob=await response.blob(), url=URL.createObjectURL(blob), a=el('a',{href:url,download:(disposition.match(/filename="?([^";]+)"?/i)||[])[1]||'PeakGear_Report'});
            document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
            exportMessage.textContent='Download prepared.';
        } catch(err){exportMessage.textContent=err.message||'Download failed. Try again.';}
        finally{exportButton.disabled=false;}
    }));
})();
