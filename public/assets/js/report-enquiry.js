(() => {
    'use strict';
    const config = JSON.parse(document.getElementById('enquiry-config').textContent);
    const form = document.getElementById('report-filters'), type = form.elements.type;
    const root = document.getElementById('enquiry-controls'), details = document.getElementById('enquiry-advanced');
    const message = document.getElementById('enquiry-message'), hidden = document.getElementById('enquiry-state');
    root.className = 'enquiry-controls';
    const el = (tag, attrs = {}, ...children) => {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(attrs)) {
            if (key === 'class') node.className = value;
            else if (key === 'on') node.addEventListener('click', value);
            else if (key === 'change') node.addEventListener('change', value);
            else if (key === 'input') node.addEventListener('input', value);
            else node.setAttribute(key, value);
        }
        node.append(...children); return node;
    };
    const label = (name, input) => el('label', {}, name, input);
    const select = (options, value, callback) => {
        const node = el('select', {class:'form-select'});
        for (const [key, name] of Object.entries(options)) node.add(new Option(name, key));
        if (Object.hasOwn(options, value)) node.value = value;
        node.addEventListener('change', () => callback(node.value));
        return node;
    };
    const input = (value, callback, kind = 'text', more = {}) => {
        const node = el('input', {class:'form-control',type:kind,...more});
        node.value = typeof value === 'string' || typeof value === 'number' ? value : '';
        node.addEventListener('input', () => callback(node.value)); return node;
    };
    const btn = (name, action, icon = 'plus-lg') => el('button',{type:'button',class:'btn btn-outline-green btn-sm',on:action},el('i',{class:'bi bi-'+icon,'aria-hidden':'true'}),' '+name);
    const fieldset = (name, ...content) => el('fieldset',{},el('legend',{},name),...content);
    const def = () => config.definitions[type.value];
    const map = fields => Object.fromEntries(Object.entries(fields).map(([key,m])=>[key,m.label]));
    const initial = () => ({period:'all',context:{},dateField:def().dates[0]||'',conditions:{match:'all',children:[]},mode:'rows',columns:[...def().defaults],groups:[],calcs:[{fn:'count'}],sort:[],limit:''});
    let state = {...initial(),...(config.state && !Array.isArray(config.state) ? config.state : {})};
    // Ignore malformed state for editing; server independently rejects invalid requests.
    const sanitizeGroup = (g, depth=0) => {
        if (!g || !Array.isArray(g.children) || depth>2) return {match:'all',children:[]};
        return {match:g.match==='any'?'any':'all',children:g.children.slice(0,18).filter(c=>c&&typeof c==='object').map(c=>Array.isArray(c.children)?sanitizeGroup(c,depth+1):c)};
    };
    state.conditions=sanitizeGroup(state.conditions);
    for (const key of ['columns','groups','calcs','sort']) if (!Array.isArray(state[key])) state[key]=initial()[key];
    if (!state.context || typeof state.context!=='object' || Array.isArray(state.context)) state.context={};
    if (!def().dates.includes(state.dateField)) state.dateField=def().dates[0]||'';
    const dirty = () => { message.hidden=false; message.textContent='Search settings changed. Select Search to apply them; the results and export still use the previous search.'; };
    const update = () => {
        const controls=[...root.querySelectorAll('button,select,input')], index=controls.indexOf(document.activeElement);
        for(const panel of root.querySelectorAll('.enquiry-option-panel')) {
            const key=panel.getAttribute('data-panel');
            if(panel.open)expanded.add(key);else expanded.delete(key);
        }
        dirty(); render();
        if(index>=0) root.querySelectorAll('button,select,input')[Math.min(index,root.querySelectorAll('button,select,input').length-1)]?.focus({preventScroll:true});
    };
    details.addEventListener('toggle',()=>details.querySelector('summary').setAttribute('aria-expanded',String(details.open)));
    type.addEventListener('change',()=>{state=initial();showPeriod=false;expanded.clear();form.elements.q.value='';dirty();render();});
    form.elements.q.addEventListener('input',dirty);
    let showPeriod=state.period!=='all';
    const expanded=new Set();
    const newCondition = field => ({field,op:def().fields[field].type==='text'&&!def().fields[field].options.length?'contains':'eq',value:''});
    const optionsPanel=(key,title,content,description='')=>{
        const panel=el('details',{class:'enquiry-option-panel','data-panel':key});
        panel.open=expanded.has(key);
        panel.addEventListener('toggle',()=>{if(!panel.isConnected)return;if(panel.open) expanded.add(key);else expanded.delete(key);});
        panel.append(el('summary',{},title,description?el('span',{class:'enquiry-option-count'},description):''),content);
        return panel;
    };
    const changedControl=new WeakMap();
    function condition(c, fields, rerender, remove, fixedField=false) {
        if (!c || typeof c!=='object') c={};
        if (!Object.hasOwn(fields,c.field)) c.field=Object.keys(fields)[0];
        const meta=fields[c.field], ops=config.operators[meta.type];
        if (!Object.hasOwn(ops,c.op)) c.op='eq';
        const f=select(map(fields),c.field,v=>{c.field=v;c.op='eq';c.value='';c.end='';rerender();});
        const o=select(ops,c.op,v=>{c.op=v;c.value='';c.end='';rerender();});
        const values=el('div',{class:'enquiry-values'});
        if (!['null','present'].includes(c.op)) {
            const kind=meta.type==='number'&&!['in','not_in'].includes(c.op)?'number':meta.type==='date'?'date':'text';
            const choices=meta.options||[];
            const v=choices.length&&['eq','ne'].includes(c.op)?
                select({'':'Choose…',...Object.fromEntries(choices.map(x=>[x,x.replaceAll('_',' ')]))},c.value,x=>{c.value=x;dirty();}):
                input(c.value,x=>{c.value=x;dirty();},kind,{...(kind==='number'?{step:'any'}:{maxlength:'150'}),...(c.op==='in'||c.op==='not_in'?{placeholder:'Comma-separated values'}:{})});
            values.append(label(c.op==='between'?'From':'Value',v));
            changedControl.set(c,v);
            if(c.op==='between') values.append(label('To',input(c.end,x=>{c.end=x;dirty();},kind,kind==='number'?{step:'any'}:{})));
        }
        const removeButton=btn('Remove',remove,'x-lg');removeButton.setAttribute('aria-label','Remove '+meta.label+' filter');
        return el('div',{class:'enquiry-condition'},fixedField?el('div',{class:'enquiry-field-name'},el('span',{},'Filter'),el('strong',{},meta.label)):label('Field',f),label('Comparison',o),values,removeButton);
    }
    function filterPicker(g, depth) {
        const fields=def().fields;
        const available={'':'Choose a filter…'};
        if(depth===0&&def().dates.length&&!showPeriod) available.__period='Reporting period';
        // Put everyday report fields first, then expose the remaining approved fields.
        const preferred=['status','payment_status','refund_status','category','equipment_status','payment_method','customer_name','equipment_name','total_amount','amount','pickup_date','return_due_date','created_at'];
        for(const key of [...new Set([...preferred,...Object.keys(fields)])]) if(fields[key]) available[key]=fields[key].label;
        let selected='';
        const add=btn('Add filter',()=>{
            if(!selected) return;
            if(selected==='__period'){showPeriod=true;update();return;}
            if(!Object.hasOwn(fields,selected)) return;
            const added=newCondition(selected);g.children.push(added);update();
            changedControl.get(added)?.focus({preventScroll:true});
        });
        add.disabled=true;
        const picker=select(available,'',v=>{selected=v;add.disabled=!v;});
        const actions=el('div',{class:'enquiry-filter-picker'},label(depth?'Add a group filter':'Choose filter',picker),add);
        return actions;
    }
    function group(g, depth=0) {
        const box=el('div',{class:depth?'enquiry-group':'enquiry-root-group'});
        if (!g||!Array.isArray(g.children)) return box;
        // Keep the matching mode visible only when it can affect results.
        if(g.children.length>1) box.append(el('div',{class:'enquiry-match'},label('Match',select({all:'All filters',any:'Any filter'},g.match,v=>{g.match=v;dirty();}))));
        g.children.forEach((c,i)=>{
            const remove=()=>{g.children.splice(i,1);if(g.children.length<2)g.match='all';update();};
            if(c&&Array.isArray(c.children)) box.append(el('div',{class:'enquiry-nested'},group(c,depth+1),btn('Remove group',remove,'x-lg')));
            else box.append(condition(c,def().fields,update,remove,true));
        });
        box.append(filterPicker(g,depth));
        if(depth<2&&g.children.length>1) box.append(el('div',{class:'enquiry-small-actions'},btn('Add filter group',()=>{g.children.push({match:'all',children:[]});update();})));
        return box;
    }
    function checks(fields, selected, callback) {
        return el('div',{class:'enquiry-checks'},...Object.entries(fields).map(([key,meta])=>{
            const cb=el('input',{type:'checkbox',change:e=>callback(key,e.target.checked)});
            cb.checked=selected.includes(key);return label(meta.label,cb);
        }));
    }
    function render() {
        const d=def(), sections=[];
        const filters=fieldset('Filters');
        if(d.dates.length&&showPeriod) {
            const dates=Object.fromEntries(d.dates.map(k=>[k,d.fields[k].label]));
            const period=el('div',{class:'enquiry-grid enquiry-period'},label('Reporting period',select(config.periods,state.period,v=>{state.period=v;update();})));
            if(state.period!=='all') period.append(label('Date field',select(dates,state.dateField,v=>{state.dateField=v;dirty();})));
            if(state.period==='custom') period.append(label('Start date',input(state.from,v=>{state.from=v;dirty();},'date')),label('End date',input(state.until,v=>{state.until=v;dirty();},'date')));
            period.append(btn('Remove',()=>{showPeriod=false;state.period='all';delete state.from;delete state.until;update();},'x-lg'));
            filters.append(period);
        }
        // Preserve previously applied contextual filters without exposing every unused field.
        for(const [key,value] of Object.entries(state.context)) {
            if(!value||!d.fields[key]) continue;
            const meta=d.fields[key], change=v=>{state.context[key]=v;dirty();};
            const control=meta.options.length?select({'':'All',...Object.fromEntries(meta.options.map(v=>[v,v.replaceAll('_',' ')]))},value,change):input(value,change,'text',{maxlength:'150'});
            filters.append(el('div',{class:'enquiry-legacy-filter'},label(meta.label,control),btn('Remove',()=>{delete state.context[key];update();},'x-lg')));
        }
        filters.append(group(state.conditions));
        sections.push(filters);
        const grouping=el('div',{class:'enquiry-option-content'},el('div',{class:'enquiry-grid'},label('Show',select({rows:'Individual records',summary:'Grouped summary'},state.mode,v=>{state.mode=v;state.sort=[];delete state.threshold;update();}))));
        const calculations=el('div',{class:'enquiry-option-content'});
        let sortFields=d.fields;
        if(state.mode==='summary') {
            grouping.append(el('p',{class:'admin-note'},'Group by up to three fields. Leave all unchecked for one overall summary.'),
                checks(d.fields,state.groups,(key,on)=>{state.groups=on?[...state.groups,key]:state.groups.filter(x=>x!==key);state.sort=[];delete state.threshold;update();}));
            sortFields=Object.fromEntries(state.groups.filter(k=>d.fields[k]).map(k=>[k,d.fields[k]]));
            state.calcs.forEach((c,i)=>{
                if(!c||typeof c!=='object') return;
                const fn=Object.hasOwn(config.calculations,c.fn)?c.fn:'count';
                const fields=Object.fromEntries(Object.entries(d.fields).filter(([,m])=>!['sum','avg'].includes(fn)||m.type==='number'));
                if(fn!=='count'&&!Object.hasOwn(fields,c.field)) c.field=Object.keys(fields)[0];
                const row=el('div',{class:'enquiry-grid'},label('Calculation '+(i+1),select(config.calculations,fn,v=>{c.fn=v;state.sort=[];delete state.threshold;update();})));
                if(fn!=='count') row.append(label('Field',select(map(fields),c.field,v=>{c.field=v;state.sort=[];delete state.threshold;update();})));
                row.append(btn('Remove calculation',()=>{state.calcs.splice(i,1);state.sort=[];delete state.threshold;update();},'x-lg'));calculations.append(row);
                sortFields['calc_'+i]={label:config.calculations[fn]+(fn!=='count'?' — '+fields[c.field]?.label:''),type:fn==='count'||fn==='distinct'?'number':fields[c.field]?.type||'number',options:[]};
            });
            if(state.calcs.length<4) calculations.append(el('div',{class:'enquiry-small-actions'},btn('Add calculation',()=>{state.calcs.push({fn:'count'});update();})));
            const thresholds=Object.fromEntries(Object.entries(sortFields).filter(([k,m])=>k.startsWith('calc_')&&m.type==='number'));
            if(Object.keys(thresholds).length) {
                if(state.threshold) calculations.append(condition(state.threshold,thresholds,update,()=>{delete state.threshold;update();}));
                else calculations.append(el('div',{class:'enquiry-small-actions'},btn('Add summary threshold',()=>{state.threshold={field:Object.keys(thresholds)[0],op:'gt',value:''};update();})));
            }
        }
        if(state.mode==='rows') sections.push(optionsPanel('columns','Columns',el('div',{class:'enquiry-option-content'},checks(d.fields,state.columns,(key,on)=>{state.columns=on?[...state.columns,key]:state.columns.filter(x=>x!==key);dirty();})),state.columns.length+' selected'));
        sections.push(optionsPanel('grouping','Grouped summaries',grouping,state.mode==='summary'?'Enabled':''));
        if(state.mode==='summary') sections.push(optionsPanel('calculations','Calculations',calculations,state.calcs.length+' selected'));
        const ordering=el('div',{class:'enquiry-option-content'});
        state.sort.forEach((s,i)=>{
            if(!s||typeof s!=='object') return;
            ordering.append(el('div',{class:'enquiry-grid'},label('Sort by',select(map(sortFields),s.field,v=>{s.field=v;dirty();})),label('Direction',select({asc:'Ascending (lowest first)',desc:'Descending (highest first)'},s.dir,v=>{s.dir=v;dirty();})),btn('Remove sort',()=>{state.sort.splice(i,1);update();},'x-lg')));
        });
        if(state.sort.length<3&&Object.keys(sortFields).length) ordering.append(el('div',{class:'enquiry-small-actions'},btn('Add sort field',()=>{state.sort.push({field:Object.keys(sortFields)[0],dir:'desc'});update();})));
        sections.push(optionsPanel('ordering','Sorting',ordering,state.sort.length?'Customised':''));
        const limit=el('div',{class:'enquiry-option-content'},el('div',{class:'enquiry-grid'},label('Maximum results (optional)',input(state.limit,v=>{state.limit=v;dirty();},'number',{min:'1',max:'5000',step:'1',placeholder:'All results'}))));
        sections.push(optionsPanel('limit','Result limit',limit,state.limit?String(state.limit):''));root.replaceChildren(...sections);
    }
    render();
    form.addEventListener('invalid',e=>{
        details.open=true;
        const panel=e.target.closest('.enquiry-option-panel');if(panel)panel.open=true;
    },true);
    form.addEventListener('submit',e=>{
        hidden.value=JSON.stringify(state);
        if(new URLSearchParams(new FormData(form)).toString().length>7000){e.preventDefault();details.open=true;message.hidden=false;message.textContent='Use fewer conditions or shorter values before searching.';return;}
        message.hidden=false;message.textContent='Searching…';document.getElementById('enquiry-search').textContent='Searching…';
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
