import {config,limits} from './config.mjs';
import {createScene,specimen} from './scene.mjs';
import {crossings} from './path.mjs';

const source=document.querySelector('#conveyor-data');
const catalog=JSON.parse(source.textContent);
const ids=catalog.map(item=>item.code);
const select=s=>document.querySelector(s);
const host=select('#conveyor-scene');
const scene=createScene();
host.replaceChildren(scene.root);
const speed=select('#conveyor-speed');
const status=select('#reading-status');
const result=select('#reading-detail');
const toggle=select('#conveyor-play');
const motion=matchMedia('(prefers-reduced-motion: reduce)');
let distance=0, latest=null, playing=!motion.matches, visible=false, request=0, lastClock=0;
let shownIndex=null;
const clipControls=select('#preview-controls');
clipControls.hidden=false;

function renderInfo(scanning) {
    const label=scanning!==null?'読み取り中':latest===null?'読み取り待機中':'読み取り完了';
    const next=label+(latest===null?'':`　${String(latest+1).padStart(2,'0')} / ${String(catalog.length).padStart(2,'0')}`);
    if(status.textContent!==next) status.textContent=next;
    if(latest===shownIndex) return;
    shownIndex=latest;
    result.hidden=latest===null;
    if(latest===null) return;
    const item=catalog[latest];
    result.querySelector('img').src=item.icon;
    result.querySelector('h2').textContent=item.name;
    result.querySelector('.reading-kind').textContent=item.category;
    result.querySelector('.reading-foods').textContent=item.foods;
    if(!motion.matches) result.animate([{opacity:.35},{opacity:1}],{duration:220});
}
function render() {
    const {scanning}=scene.draw(distance,ids);
    renderInfo(scanning);
}
function advance(delta) {
    const next=distance+delta;
    for(const event of crossings(distance,next)) latest=event.index;
    distance=next;
    render();
}
function tick(now) {
    request=0;
    if(lastClock) advance(Math.min((now-lastClock)/1000,.12)*Number(speed.value)*limits.speed);
    lastClock=now;
    schedule();
}
function schedule() {
    const running=playing&&visible&&!document.hidden;
    toggle.textContent=playing?'一時停止':'再生';
    if(running&&!request) request=requestAnimationFrame(tick);
    if(!running) {
        cancelAnimationFrame(request);
        request=0;
        lastClock=0;
    }
}
toggle.addEventListener('click',()=>{playing=!playing;schedule();});
const observer=new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;schedule();});
observer.observe(host);
document.addEventListener('visibilitychange',schedule);
motion.addEventListener('change',()=>{if(motion.matches) { playing=false; schedule(); }});
render();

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
apparatus.draw(0,ids);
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
    mountCard(equipment,label,specimen({kind}));
}
for(const item of catalog) {
    mountCard(select('#preview-ingredients'),item.name,specimen({kind:'ingredient',id:item.code}),item.icon);
    mountCard(select('#preview-loaded'),item.name,specimen({kind:'loaded',id:item.code}));
}
for(const [angle,label] of [[Math.PI,'左'],[Math.PI*.75,'左斜め'],[Math.PI/2,'手前'],[Math.PI/4,'右斜め'],[0,'右']]) {
    mountCard(select('#preview-turns'),label,specimen({angle}));
}
select('#gallery').hidden=false;
