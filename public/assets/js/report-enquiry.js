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
        dirty(); render();
        if(index>=0) root.querySelectorAll('button,select,input')[Math.min(index,root.querySelectorAll('button,select,input').length-1)]?.focus({preventScroll:true});
    };
    details.addEventListener('toggle',()=>details.querySelector('summary').setAttribute('aria-expanded',String(details.open)));
    type.addEventListener('change',()=>{state=initial();form.elements.q.value='';update();});
    form.elements.q.addEventListener('input',dirty);
    const newCondition = () => ({field:Object.keys(def().fields).find(k=>def().fields[k].options.length)||Object.keys(def().fields)[0],op:'eq',value:''});
    function condition(c, fields, rerender, remove) {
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
            if(c.op==='between') values.append(label('To',input(c.end,x=>{c.end=x;dirty();},kind,kind==='number'?{step:'any'}:{})));
        }
        return el('div',{class:'enquiry-condition'},label('Field',f),label('Comparison',o),values,btn('Remove',remove,'x-lg'));
    }
    function group(g, depth=0) {
        const box=el('div',{class:'enquiry-group'});
        if (!g||!Array.isArray(g.children)) return box;
        box.append(el('div',{class:'enquiry-grid'},label('Match',select({all:'All conditions',any:'Any condition'},g.match,v=>{g.match=v;dirty();}))));
        g.children.forEach((c,i)=>{
            const remove=()=>{g.children.splice(i,1);update();};
            if(c&&Array.isArray(c.children)) box.append(group(c,depth+1),btn('Remove group',remove,'x-lg'));
            else box.append(condition(c,def().fields,update,remove));
        });
        const actions=el('div',{class:'enquiry-small-actions'},btn('Add condition',()=>{g.children.push(newCondition());update();}));
        if(depth<2) actions.append(btn('Add condition group',()=>{g.children.push({match:'all',children:[newCondition()]});update();}));
        box.append(actions);return box;
    }
    function checks(fields, selected, callback) {
        return el('div',{class:'enquiry-checks'},...Object.entries(fields).map(([key,meta])=>{
            const cb=el('input',{type:'checkbox',change:e=>callback(key,e.target.checked)});
            cb.checked=selected.includes(key);return label(meta.label,cb);
        }));
    }
    function render() {
        const d=def(), sections=[];
        if(d.dates.length) {
            const dates=Object.fromEntries(d.dates.map(k=>[k,d.fields[k].label]));
            const period=el('div',{class:'enquiry-grid'},label('Reporting period',select(config.periods,state.period,v=>{state.period=v;update();})));
            if(state.period!=='all') period.append(label('Date field',select(dates,state.dateField,v=>{state.dateField=v;dirty();})));
            if(state.period==='custom') period.append(label('Start date',input(state.from,v=>{state.from=v;dirty();},'date')),label('End date',input(state.until,v=>{state.until=v;dirty();},'date')));
            sections.push(fieldset('Reporting period',period));
        }
        const contextKeys=['status','category','payment_method','payment_status','refund_status','equipment_status','adjustment_type','customer_name','equipment_name','environment'].filter(k=>d.fields[k]);
        if(contextKeys.length) {
            const context=el('div',{class:'enquiry-grid'});
            for(const key of contextKeys) {
                const meta=d.fields[key], change=v=>{state.context[key]=v;dirty();};
                const control=meta.options.length?select({'':'All',...Object.fromEntries(meta.options.map(v=>[v,v.replaceAll('_',' ')]))},state.context[key]||'',change):input(state.context[key],change,'text',{maxlength:'150',placeholder:'Any'});
                context.append(label(meta.label,control));
            }
            sections.push(fieldset('Filter records',context));
        }
        sections.push(fieldset('Custom conditions',el('p',{class:'admin-note'},'Filter by status, category, customer, equipment, amounts or other report fields.'),group(state.conditions)));
        const display=fieldset('Display options',el('div',{class:'enquiry-grid'},label('Show',select({rows:'Individual records',summary:'Grouped summary'},state.mode,v=>{state.mode=v;state.sort=[];delete state.threshold;update();}))));
        let sortFields=d.fields;
        if(state.mode==='summary') {
            display.append(el('p',{class:'admin-note'},'Group by up to three fields. Leave all unchecked for one overall summary.'),
                checks(d.fields,state.groups,(key,on)=>{state.groups=on?[...state.groups,key]:state.groups.filter(x=>x!==key);state.sort=[];delete state.threshold;update();}));
            sortFields=Object.fromEntries(state.groups.filter(k=>d.fields[k]).map(k=>[k,d.fields[k]]));
            state.calcs.forEach((c,i)=>{
                if(!c||typeof c!=='object') return;
                const fn=Object.hasOwn(config.calculations,c.fn)?c.fn:'count';
                const fields=Object.fromEntries(Object.entries(d.fields).filter(([,m])=>!['sum','avg'].includes(fn)||m.type==='number'));
                if(fn!=='count'&&!Object.hasOwn(fields,c.field)) c.field=Object.keys(fields)[0];
                const row=el('div',{class:'enquiry-grid'},label('Calculation '+(i+1),select(config.calculations,fn,v=>{c.fn=v;state.sort=[];delete state.threshold;update();})));
                if(fn!=='count') row.append(label('Field',select(map(fields),c.field,v=>{c.field=v;state.sort=[];delete state.threshold;update();})));
                row.append(btn('Remove calculation',()=>{state.calcs.splice(i,1);state.sort=[];delete state.threshold;update();},'x-lg'));display.append(row);
                sortFields['calc_'+i]={label:config.calculations[fn]+(fn!=='count'?' — '+fields[c.field]?.label:''),type:fn==='count'||fn==='distinct'?'number':fields[c.field]?.type||'number',options:[]};
            });
            if(state.calcs.length<4) display.append(el('div',{class:'enquiry-small-actions'},btn('Add calculation',()=>{state.calcs.push({fn:'count'});update();})));
            const thresholds=Object.fromEntries(Object.entries(sortFields).filter(([k,m])=>k.startsWith('calc_')&&m.type==='number'));
            if(Object.keys(thresholds).length) {
                if(state.threshold) display.append(condition(state.threshold,thresholds,update,()=>{delete state.threshold;update();}));
                else display.append(el('div',{class:'enquiry-small-actions'},btn('Add summary threshold',()=>{state.threshold={field:Object.keys(thresholds)[0],op:'gt',value:''};update();})));
            }
        } else {
            display.append(el('p',{class:'admin-note'},'Choose the columns shown in your table and exports.'),checks(d.fields,state.columns,(key,on)=>{state.columns=on?[...state.columns,key]:state.columns.filter(x=>x!==key);dirty();}));
        }
        sections.push(display);
        const ordering=fieldset('Ordering and result limit');
        state.sort.forEach((s,i)=>{
            if(!s||typeof s!=='object') return;
            ordering.append(el('div',{class:'enquiry-grid'},label('Sort by',select(map(sortFields),s.field,v=>{s.field=v;dirty();})),label('Direction',select({asc:'Ascending (lowest first)',desc:'Descending (highest first)'},s.dir,v=>{s.dir=v;dirty();})),btn('Remove sort',()=>{state.sort.splice(i,1);update();},'x-lg')));
        });
        if(state.sort.length<3&&Object.keys(sortFields).length) ordering.append(el('div',{class:'enquiry-small-actions'},btn('Add sort field',()=>{state.sort.push({field:Object.keys(sortFields)[0],dir:'desc'});update();})));
        ordering.append(el('div',{class:'enquiry-grid'},label('Maximum results (optional)',input(state.limit,v=>{state.limit=v;dirty();},'number',{min:'1',max:'5000',step:'1',placeholder:'All results'}))));
        sections.push(ordering);root.replaceChildren(...sections);
    }
    render();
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
