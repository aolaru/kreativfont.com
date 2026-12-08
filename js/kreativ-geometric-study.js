(() => {
  const weight=document.querySelector('#kfg-geo-weight'), width=document.querySelector('#kfg-geo-width');
  const sample=document.querySelector('#kfg-geo-sample'), download=document.querySelector('#kfg-geo-download');
  const status=document.querySelector('#kfg-geo-status'), preview=document.querySelector('.kfg-geo-preview');
  let worker=null, face=null, fontBytes=null, busy=false, latest=0, timer=null, lastSettings=null;
  function fail() { if(worker) worker.terminate(); worker=null; busy=false; fontBytes=null; download.disabled=true; status.textContent='Could not generate the font. Check your connection, then move a slider to retry.'; }
  function start() {
    if (busy) return;
    if (!worker) {
      try { worker=new Worker(kreativGeometricStudy.workerUrl); }
      catch(error) { fail(); return; }
      worker.onerror=fail;
      worker.onmessage=async ({data}) => {
        busy=false;
        if(data.error) { fail(); return; }
        if(data.id!==latest) { start(); return; }
        try {
          const bytes=data.font, next=new FontFace('KreativGeometry', bytes);
          await next.load();
          if(data.id!==latest) { start(); return; }
          document.fonts.add(next); if(face) document.fonts.delete(face); face=next;
          fontBytes=bytes; lastSettings={weight:data.weight,width:data.width};
          preview.classList.add('kfg-geo-ready'); download.disabled=false; status.textContent='';
        } catch(error) { fail(); }
      };
    }
    busy=true;
    worker.postMessage({id:latest,weight:Number(weight.value),width:Number(width.value),sourceUrl:kreativGeometricStudy.sourceUrl});
  }
  function update() {
    document.querySelector('#kfg-geo-weight-value').value=weight.value;
    document.querySelector('#kfg-geo-width-value').value=width.value;
    latest++; fontBytes=null; download.disabled=true; status.textContent='Updating preview…';
    clearTimeout(timer); timer=setTimeout(start,150);
  }
  [weight,width].forEach(input=>input.addEventListener('input',update));
  sample.addEventListener('input',()=>{const before=sample.value.slice(0,sample.selectionStart); sample.value=sample.value.replace(/[^HOAnoa \n]/g,''); const pos=before.replace(/[^HOAnoa \n]/g,'').length; sample.setSelectionRange(pos,pos);});
  download.addEventListener('click',()=>{
    if(!fontBytes || !lastSettings) return;
    const url=URL.createObjectURL(new Blob([fontBytes],{type:'font/ttf'}));
    const link=document.createElement('a'); link.href=url; link.download=`kreativ-geometry-test-${lastSettings.weight}-${lastSettings.width}.ttf`; link.click();
    setTimeout(()=>URL.revokeObjectURL(url),10000); status.textContent='Your test font is ready.';
  });
  update();
})();
