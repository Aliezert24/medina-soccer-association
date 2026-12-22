(function(){
function init(){document.querySelectorAll('.msa-identity').forEach(function(section,index){
 // Keep the community content, but place it after Foundation when it separates news and Foundation.
 const previous=section.previousElementSibling;
 if(previous && previous.classList.contains('msa-community') && previous.previousElementSibling && previous.previousElementSibling.classList.contains('msa-billboard-section')) section.after(previous);
 const details=Array.from(section.children).filter(el=>el.tagName==='DETAILS');
 if(details.length!==4 || section.classList.contains('msa-tabs-ready'))return;
 const nav=document.createElement('div');nav.className='msa-foundation-tabs';nav.setAttribute('role','tablist');nav.setAttribute('aria-label','The Foundation of MSA');
 const labels=['Mission','Vision','Core Values','Philosophy'];
 const buttons=[],panels=[];
 function select(i,focus){buttons.forEach((b,j)=>{b.setAttribute('aria-selected',String(i===j));b.tabIndex=i===j?0:-1;panels[j].hidden=i!==j;});if(focus)buttons[i].focus();}
 details.forEach((detail,i)=>{const b=document.createElement('button');b.type='button';b.id=`msa-tab-${index}-${i}`;b.textContent=labels[i];b.setAttribute('role','tab');b.setAttribute('aria-controls',`msa-panel-${index}-${i}`);nav.append(b);buttons.push(b);
 const panel=document.createElement('div');panel.className='msa-foundation-panel';panel.id=`msa-panel-${index}-${i}`;panel.setAttribute('role','tabpanel');panel.setAttribute('aria-labelledby',b.id);panel.tabIndex=0;const heading=document.createElement('h3');heading.textContent=detail.querySelector('summary').textContent;panel.append(heading);Array.from(detail.children).filter(el=>el.tagName!=='SUMMARY').forEach(el=>panel.append(el.cloneNode(true)));panels.push(panel);
 b.addEventListener('click',()=>select(i,false));b.addEventListener('keydown',e=>{let next=({ArrowRight:(i+1)%4,ArrowLeft:(i+3)%4,Home:0,End:3})[e.key];if(next!==undefined){e.preventDefault();select(next,true);}});
 });
 const card=document.createElement('div');card.className='msa-foundation-card';const children=Array.from(section.children);section.append(card);children.forEach(el=>card.append(el));card.insertBefore(nav,details[0]);panels.forEach(p=>card.insertBefore(p,details[0]));select(0,false);section.classList.add('msa-tabs-ready');
});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
