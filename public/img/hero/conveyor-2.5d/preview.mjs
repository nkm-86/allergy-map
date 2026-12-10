import {catalog} from './player.mjs';
import {createScene,specimen} from './scene.mjs';

const select=s=>document.querySelector(s);

function mountCard(host,caption,asset,comparison) {
    const figure=document.createElement('figure');
    const drawing=document.createElement('div');
    drawing.className='specimen-drawing';
    drawing.append(asset);
    if(comparison) {
        const icon=document.createElement('img');
        icon.src=comparison;
        icon.alt='既存の2Dアイコン';
        drawing.append(icon);
    }
    const label=document.createElement('figcaption');
    label.textContent=caption;
    figure.append(drawing,label);
    host.append(figure);
}
const equipment=select('#preview-equipment');
const apparatus=createScene();
apparatus.draw(0,catalog);
const conveyorOnly=apparatus.root.cloneNode(true);
for(const child of conveyorOnly.querySelectorAll(':scope > g:not([data-layer=belt])')) child.remove();
// Keep SVG clip ids unique even when displayed next to the live drawing.
for(const def of conveyorOnly.querySelectorAll('clipPath')) {
    const old=def.id;
    def.id+='-gallery';
    for(const node of conveyorOnly.querySelectorAll('[clip-path]')) {
        if(node.getAttribute('clip-path')==='url(#'+old+')') node.setAttribute('clip-path','url(#'+def.id+')');
    }
}
mountCard(equipment,'U字ベルトコンベア',conveyorOnly);
for(const [kind,label] of [['pallet','搬送パレット'],['cover','未確認ボックス'],['covered','パレットと未確認ボックス'],['gate','ゲート・最大高の原材料・読み取り面'],['shadow','接地影'],['bend','カーブ上の接地']]) {
    mountCard(equipment,label,specimen({kind,item:catalog.find(item=>item.code===(kind==='gate'?'milk':'egg'))}));
}
for(const item of catalog) {
    mountCard(select('#preview-ingredients'),item.name,specimen({kind:'ingredient',item}),item.icon);
    mountCard(select('#preview-loaded'),item.name,specimen({kind:'loaded',item}));
}
for(const [angle,label] of [[Math.PI,'左'],[Math.PI*.75,'左斜め'],[Math.PI/2,'手前'],[Math.PI/4,'右斜め'],[0,'右']]) {
    mountCard(select('#preview-turns'),label,specimen({angle}));
}
select('#gallery').hidden=false;
