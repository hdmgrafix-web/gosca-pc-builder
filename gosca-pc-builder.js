(function(){
  'use strict';
  var root=document.getElementById('gosca-pc');
  if(!root) return;
  var data=JSON.parse(root.querySelector('.gosca-pc-data').textContent);
  var keys=Object.keys(data.steps), selected={}, index=0;
  var find=function(sel){return root.querySelector(sel);};
  var el=function(tag,text,cls){var node=document.createElement(tag); if(text!==undefined) node.textContent=text; if(cls) node.className=cls; return node;};
  var money=new Intl.NumberFormat('en-ZA',{style:'currency',currency:data.currency});
  var norm=function(v){return String(v||'').toLowerCase().replace(/[^a-z0-9]/g,'');};
  function form(v){
    var n=norm(v),map={matx:'microatx',uatx:'microatx',microatx:'microatx',microatxformfactor:'microatx',mitx:'itx',miniitx:'itx',itx:'itx',eatx:'extendedatx',extendedatx:'extendedatx'};
    return map[n]||n;
  }
  function ram(v){var m=String(v||'').match(/\bDDR([345])\b/i);return m?'ddr'+m[1]:'';}
  function issues(items){
    items=items||selected;
    var errors=[],notes=[],checks=[];
    function spec(k){return items[k] && items[k].spec;}
    var c=spec('case'),m=spec('motherboard'),cpu=spec('cpu'),mem=spec('memory'),p=spec('psu'),cool=spec('cooler');
    if(m&&cpu){
      var a=norm(m.socket),b=norm(cpu.socket),list=m.supported_cpu_skus||[],sku=String(cpu.sku||'').toUpperCase(),listed=!!sku&&list.indexOf(sku)>=0;
      if(a&&b&&a!==b) errors.push('Processor and motherboard sockets do not match.');
      else if(sku&&list.length&&m.cpu_support_complete&&!listed) errors.push('This CPU is not in the recorded motherboard support list.');
      else if(!a||!b) notes.push('Confirm CPU and motherboard socket compatibility with GOSCA.');
      else {
        checks.push({keys:['cpu','motherboard'],message:listed?'CPU appears in the recorded motherboard support list.':'CPU and motherboard sockets match.'});
        notes.push('Confirm the motherboard CPU support list and BIOS version with GOSCA.');
      }
    }
    if(m&&mem){var a=ram(m.ram),b=ram(mem.ram);if(a&&b&&a!==b) errors.push('Memory and motherboard RAM types do not match.');else if(!a||!b) notes.push('Confirm memory type compatibility with GOSCA.');else checks.push({keys:['motherboard','memory'],message:'Memory type matches the motherboard.'});}
    if(c&&m){var f=form(m.form);if(c.supports&&f){if(c.supports.split(/[,|;]+/).map(form).indexOf(f)<0) errors.push('The motherboard form factor does not fit the case.');}else notes.push('Confirm case and motherboard dimensions with GOSCA.');}
    if(p){
      var gpu=spec('gpu');
      if(p.psu>0&&gpu&&gpu.recommended_psu>p.psu) notes.push('Power supply is below the graphics card manufacturer recommendation. Confirm the full build power requirement with GOSCA.');
      var draw=0,known=false;
      ['cpu','gpu'].forEach(function(k){var v=spec(k);if(v&&v.watts>0){draw+=Number(v.watts);known=true;}});
      if(p.psu>0&&known&&p.psu<draw+100) errors.push('Power supply may be too small: allow at least 100 W above the listed CPU and GPU draw.');
      if(!p.psu||!known||(cpu&&!cpu.watts)||(spec('gpu')&&!spec('gpu').watts)) notes.push('Confirm power supply capacity with GOSCA.');
    }
    if(cpu&&cool){
      var socket=norm(cpu.socket);
      if(socket&&cool.cooler_sockets){if(cool.cooler_sockets.split(/[,|;\/]+/).map(norm).indexOf(socket)<0) errors.push('The CPU cooler does not support the processor socket.');}
      else notes.push('Confirm CPU cooler socket support with GOSCA.');
    }
    [['gpu','gpu_mm','case_gpu_mm','Graphics card exceeds the case clearance.','Confirm graphics card clearance with GOSCA.'],
     ['cooler','cooler_mm','case_cooler_mm','CPU cooler exceeds the case height clearance.','Confirm cooler clearance with GOSCA.']].forEach(function(rule){
      var part=spec(rule[0]);if(!c||!part) return;
      var size=Number(part[rule[1]]),limit=Number(c[rule[2]]);
      if(size>0&&limit>0){if(size>limit) errors.push(rule[3]);}else notes.push(rule[4]);
    });
    return {errors:errors,notes:notes,checks:checks};
  }
  function summary(){
    var box=find('.gosca-pc-selected');box.replaceChildren();var total=0,complete=true;
    keys.forEach(function(k,i){
      var row=el('button',undefined,'gosca-pc-line');row.type='button';
      row.append(el('span',data.steps[k].label),el('strong',selected[k]?selected[k].name:(data.steps[k].required?'Choose':'Optional')));
      row.addEventListener('click',function(){index=i;render();});box.append(row);
      if(selected[k]) total+=Number(selected[k].price);else if(data.steps[k].required) complete=false;
    });
    var result=issues(),msg=find('.gosca-pc-message');msg.replaceChildren();
    result.checks.forEach(function(v){msg.append(el('p',v.message,'pc-check'));});
    result.errors.forEach(function(v){msg.append(el('p',v,'pc-error'));});
    result.notes.forEach(function(v){msg.append(el('p',v,'pc-note'));});
    find('.gosca-pc-total').textContent='Estimated total  '+money.format(total);
    find('[name="gosca_pc_build"]').value=JSON.stringify(Object.fromEntries(keys.filter(function(k){return selected[k];}).map(function(k){return [k,selected[k].id];})));
    find('.pc-order').disabled=!complete||result.errors.length>0;
  }
  function render(){
    var steps=find('.gosca-pc-steps');steps.replaceChildren();
    keys.forEach(function(k,i){var b=el('button',(i+1)+'. '+data.steps[k].label,'pc-step'+(i===index?' active':''));b.type='button';b.setAttribute('aria-current',i===index?'step':'false');b.addEventListener('click',function(){index=i;render();});steps.append(b);});
    var key=keys[index],opts=find('.gosca-pc-options');opts.replaceChildren();
    opts.append(el('h2','Choose '+data.steps[key].label));
    if(selected[key]){var clear=el('button','Clear selection','pc-skip');clear.type='button';clear.addEventListener('click',function(){delete selected[key];render();});opts.append(clear);}
    if(!data.steps[key].required){var skip=el('button','No '+data.steps[key].label,'pc-skip');skip.type='button';skip.addEventListener('click',function(){delete selected[key];render();});opts.append(skip);}
    if(!data.catalog[key].length) opts.append(el('p','No components are available in this category yet. Please check back or contact GOSCA.','pc-empty'));
    var grid=el('div',undefined,'pc-grid');
    data.catalog[key].forEach(function(p){
      var b=el('button',undefined,'pc-product'+(selected[key]&&selected[key].id===p.id?' selected':''));b.type='button';b.setAttribute('aria-pressed',selected[key]&&selected[key].id===p.id?'true':'false');
      var candidate=Object.assign({},selected);candidate[key]=p;
      var check=issues(candidate);b.disabled=check.errors.length>0;
      var img=el('img');img.src=p.image;img.alt='';img.loading='lazy';b.append(img,el('strong',p.name),el('span',money.format(p.price)),el('small',selected[key]&&selected[key].id===p.id?'Selected':'Select component'));
      check.checks.filter(function(v){return v.keys.indexOf(key)>=0;}).forEach(function(v){b.append(el('small',v.message,'pc-check'));});
      if(check.errors.length) b.append(el('small',check.errors[0],'pc-error'));
      else if(check.notes.length) b.append(el('small','Compatibility needs review','pc-note'));
      b.addEventListener('click',function(){selected[key]=p;render();});grid.append(b);
    });opts.append(grid);
    find('.pc-prev').disabled=index===0;find('.pc-next').disabled=index===keys.length-1;
    summary();
  }
  find('.pc-prev').addEventListener('click',function(){if(index>0){index--;render();}});
  find('.pc-next').addEventListener('click',function(){if(index<keys.length-1){index++;render();}});
  render();
})();
