// Dependency-free DOM interaction fixture. Run: node tests/report_filter_ui_test.js
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
class Element {
    constructor(tag){this.tag=tag;this.children=[];this.attrs={};this.listeners={};this.value='';this.open=false;this.disabled=false;this.isConnected=true;}
    append(...nodes){this.children.push(...nodes);}
    add(node){this.append(node);if(this.children.length===1)this.value=node.value;}
    setAttribute(k,v){this.attrs[k]=String(v);}
    getAttribute(k){return this.attrs[k];}
    addEventListener(k,v){(this.listeners[k]??=[]).push(v);}
    emit(k){for(const fn of this.listeners[k]||[])fn({target:this,preventDefault(){}});}
    focus(){document.activeElement=this;}
    get textContent(){return this._text??this.children.map(x=>typeof x==='string'?x:x.textContent).join('');}
    set textContent(v){this._text=v;}
    replaceChildren(...nodes){this.children=nodes;}
    matches(s){return s.startsWith('.')?(this.className||'').split(' ').includes(s.slice(1)):this.tag===s;}
    querySelectorAll(s){const out=[];for(const child of this.children)if(child instanceof Element){if(s.split(',').some(x=>child.matches(x)))out.push(child);out.push(...child.querySelectorAll(s));}return out;}
    querySelector(s){return this.querySelectorAll(s)[0];}
}
const document={activeElement:null,createElement:t=>new Element(t),getElementById:k=>ids[k],querySelectorAll:()=>[]};
const ids=Object.fromEntries(['enquiry-config','report-filters','enquiry-controls','enquiry-advanced','enquiry-message','enquiry-state','enquiry-search','enquiry-export','enquiry-export-message'].map(k=>[k,new Element('div')]));
ids['enquiry-advanced'].append(new Element('summary'));
const type=new Element('select'),q=new Element('input'); type.value='rentals';q.value='original';
ids['report-filters'].elements={type,q};
ids['enquiry-state'].value='applied';
const field=(label,type='text',options=[])=>({label,type,options});
const definitions={rentals:{dates:['pickup_date'],defaults:['status','amount'],fields:{status:field('Rental status','text',['returned','cancelled']),amount:field('Booking value','number'),pickup_date:field('Pickup date','date')}},inventory:{dates:[],defaults:['stock'],fields:{stock:field('Stock','number')}}};
const cfg={definitions,state:{},operators:{text:{eq:'Is',ne:'Is not',contains:'Contains'},number:{eq:'Equals',gt:'Greater than',between:'Between'},date:{eq:'On',between:'Between'}},calculations:{count:'Count',sum:'Total'},periods:{all:'All time',custom:'Custom'}};
ids['enquiry-config'].textContent=JSON.stringify(cfg);
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname,'../public/assets/js/report-enquiry.js'),'utf8'),{document,Option:function(text,value){this.textContent=text;this.value=value;},FormData:class {constructor(){return [['enquiry',ids['enquiry-state'].value]];}},URLSearchParams});
const root=ids['enquiry-controls'];
const find=(s)=>root.querySelector(s);
const choose=(v)=>{const picker=find('.enquiry-filter-picker');const select=picker.querySelector('select');select.value=v;select.emit('change');picker.querySelector('button').emit('click');};
assert.equal(root.querySelectorAll('.enquiry-condition').length,0);
assert.equal(find('.enquiry-match'),undefined);
assert.ok(root.querySelectorAll('.enquiry-option-panel').every(x=>!x.open));
choose('status');
assert.equal(root.querySelectorAll('.enquiry-condition').length,1);
assert.equal(find('.enquiry-match'),undefined);
assert.equal(ids['enquiry-state'].value,'applied');
choose('amount');
assert.equal(root.querySelectorAll('.enquiry-condition').length,2);
assert.ok(find('.enquiry-match'));
const value=root.querySelectorAll('.enquiry-condition')[0].querySelector('.enquiry-values').querySelector('select');
value.value='returned';value.emit('change');
ids['report-filters'].emit('submit');
let state=JSON.parse(ids['enquiry-state'].value);
assert.deepEqual(state.conditions.children.map(x=>x.field),['status','amount']);
assert.equal(state.conditions.children[0].value,'returned');
root.querySelectorAll('.enquiry-condition')[1].querySelector('button').emit('click');
assert.equal(find('.enquiry-match'),undefined);
type.value='inventory';type.emit('change');
assert.equal(root.querySelectorAll('.enquiry-condition').length,0);
assert.equal(q.value,'');
const options=find('.enquiry-filter-picker').querySelector('select').children.map(x=>x.value);
assert.ok(options.includes('stock'));assert.ok(!options.includes('status'));assert.ok(!options.includes('__period'));
ids['report-filters'].emit('submit');state=JSON.parse(ids['enquiry-state'].value);assert.deepEqual(state.conditions.children,[]);assert.deepEqual(state.columns,['stock']);
console.log('PASS: filter add/remove, conditional match controls, collapsed sections, applied state, serialization and report reset (DOM fixture).');
