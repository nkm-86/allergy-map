import {config,limits} from './config.mjs';
import {project,sortFaces,svg,pointsAttr,FacePool,transform} from './geometry.mjs';
import {poseAt,modulo,stateAt} from './path.mjs';
import {beltLayers,beltSurface,beltSeams,palletFaces,unknownBox,scannerLayers,scannerAperture,scanBeam,indicator,contactShadow} from './equipment.mjs';
import {ingredientAssets,ingredientFaces} from './ingredients.mjs';

let serial=0;
const rootView=()=>svg('svg',{viewBox:`0 0 ${config.viewport.width} ${config.viewport.height}`,role:'img','aria-label':'U字型搬送装置と読み取りゲート'});
const group=(parent,name)=> {
    const node=svg('g',{'data-layer':name});
    parent.append(node);
    return node;
};
function clip(root,name,polygon) {
    const id='conveyor-'+name+'-'+(++serial);
    const def=svg('clipPath',{id});
    def.append(svg('polygon',{points:pointsAttr(polygon)}));
    root.append(def);
    return 'url(#'+id+')';
}
const modelPool=(parent,name,model=[])=>{
    const pool=new FacePool(group(parent,name));
    if(model.length) pool.draw(model);
    return pool;
};
const bedShadow=contactShadow(33,24);
const cargoShadow=contactShadow(22,17);
// Sprite size and painted bottom (in its 64-unit SVG viewBox).
const iconFit = {
    egg:[45,60.3], milk:[46,60.3], wheat:[45,59.3], shrimp:[51,57.3],
    crab:[48,57.3], buckwheat:[47,59.3], peanut:[49,58.3], walnut:[46,59.4], cashew:[48,57.8],
};
function iconLayer(parent) {
    const layer=group(parent,'ingredient');
    const image=svg('image',{'aria-hidden':'true'});
    layer.append(image);
    return {layer,image};
}
function drawIcon(sprite,item,pose,opacity) {
    const [size,bottom]=iconFit[item.code];
    const side=size*config.projection.scale;
    const [x,y]=project([pose.x,pose.y,pose.z]);
    for(const [name,value] of Object.entries({x:x-side/2,y:y-side*bottom/64,width:side,height:side})) {
        sprite.image.setAttribute(name,value);
    }
    if(sprite.image.getAttribute('href')!==item.icon) sprite.image.setAttribute('href',item.icon);
    sprite.layer.setAttribute('opacity',opacity);
}
function actor(parent) {
    const node=group(parent,'carrier');
    return {node,
        shadow:modelPool(node,'contact'), pallet:modelPool(node,'pallet'),
        cargoShadow:modelPool(node,'cargo-contact'), iconShadow:modelPool(node,'icon-contact'),
        ingredient:iconLayer(node), cover:modelPool(node,'cover'),
    };
}
const drawAt=(pool,shape,pose)=>pool.draw(sortFaces(transform(shape,pose)));
function drawActor(a,pose,item,blend) {
    drawAt(a.shadow,[bedShadow],pose);
    a.pallet.draw(palletFaces(pose));
    const cargoPose={...pose,z:pose.z+config.pallet.height};
    const showIcon=item&&blend>0;
    if(blend<1) drawAt(a.cargoShadow,[cargoShadow],cargoPose);
    a.cargoShadow.group.setAttribute('opacity',1-blend);
    a.iconShadow.group.setAttribute('opacity',showIcon?blend:0);
    if(showIcon) drawAt(a.iconShadow,[contactShadow(iconFit[item.code][0]*.24,7)],{...cargoPose,angle:0});
    a.ingredient.layer.setAttribute('display',showIcon?'inline':'none');
    a.cover.group.setAttribute('display',blend===1?'none':'inline');
    if(showIcon) drawIcon(a.ingredient,item,cargoPose,blend);
    if(blend<1) {
        a.cover.group.setAttribute('opacity',1-blend);
        drawAt(a.cover,unknownBox,cargoPose);
    }
}
function sortActors(lane,actors) {
    actors.sort((a,b)=>a.depth-b.depth).forEach(({node},i)=>{
        if(lane.children[i]!==node) lane.insertBefore(node,lane.children[i]??null);
    });
}
export function createScene(root=rootView()) {
    const {width,height}=config.viewport;
    const defs=svg('defs');
    root.append(defs);
    const beltClip=clip(defs,'belt',beltSurface), scanClip=clip(defs,'scan',scannerAperture);
    const conveyor=group(root,'belt');
    Object.entries(beltLayers).slice(0,3).forEach(([name,faces])=>modelPool(conveyor,name,faces));
    const seams=modelPool(conveyor,'seams');
    seams.group.setAttribute('clip-path',beltClip);
    modelPool(conveyor,'rails',beltLayers.rails);
    modelPool(root,'gate-back',scannerLayers.back);
    const upper=group(root,'upper-cargo'), lower=group(root,'lower-cargo');
    // The fixed gate shell covers near-side supports/roof, the lower lane is always in front.
    const beam=modelPool(root,'beam');
    beam.group.setAttribute('clip-path',scanClip);
    modelPool(root,'gate-front',scannerLayers.front);
    const lamp=modelPool(root,'indicator');
    root.append(lower);
    const actors=Array.from({length:config.carriers},()=>{
        const carrier=actor(upper);
        carrier.shadow.group.setAttribute('clip-path',beltClip);
        return carrier;
    });


    function draw(distance,items) {
        seams.draw(beltSeams(distance));
        const layers=[[],[]];
        let scanning=null, complete=false;
        actors.forEach((a,index)=>{
            const d=modulo(distance+index*limits.spacing,limits.length), pose=poseAt(d);
            const state=stateAt(d), isScan=state==='SCANNING', reveal=state==='REVEALING';
            if(isScan) scanning=index;
            if(reveal) complete=true;
            const [sx,sy]=project([pose.x,pose.y,pose.z]);
            const shown=sx>-80&&sx<width+80&&sy>-75&&sy<height+75;
            a.node.setAttribute('display',shown?'inline':'none');
            // Hidden carriers remain in their last layer until their next visible entrance.
            const lane=d<limits.straight?0:1;
            layers[lane].push({node:a.node,depth:pose.y-config.projection.skew*pose.x});
            if(!shown) return;
            const fade=reveal?(d-limits.reveal)/config.scanner.revealDistance:state==='REVEALED'?1:0;
            drawActor(a,pose,items[index],fade);
        });
        sortActors(upper,layers[0]);
        sortActors(lower,layers[1]);
        const scanD=scanning===null?null:modulo(distance+scanning*limits.spacing,limits.length);
        beam.draw(scanD===null?[]:scanBeam((scanD-limits.scan)/(limits.reveal-limits.scan)));
        lamp.draw([indicator(scanning!==null,complete)]);
        return {scanning,complete};
    }
    return {root, draw};
}

export function specimen({kind='pallet',item,angle=.55}={}) {
    const wide=kind==='bend';
    const root=svg('svg',{viewBox:wide?'48 78 340 248':'210 104 180 112',role:'img','aria-label':'素材プレビュー'});
    const pose={x:262,y:0,z:0,angle};
    if(kind==='gate') {
        root.setAttribute('viewBox','346 42 190 132');
        modelPool(root,'gate-back',scannerLayers.back);
        const a=actor(root);
        drawActor(a,{x:config.scanner.x,y:-config.belt.radius,z:0,angle:Math.PI},item,1);
        modelPool(root,'beam',scanBeam(.5));
        modelPool(root,'gate-front',scannerLayers.front);
    } else if(wide) {
        Object.entries(beltLayers).forEach(([name,faces])=>modelPool(root,name,faces));
        drawActor(actor(root),poseAt(limits.straight+Math.PI*config.belt.radius*.57),item,1);
    } else if(kind==='ingredient') {
        const reference=ingredientAssets[item.code];
        drawAt(modelPool(root,'contact'),[contactShadow(...reference.shadow)],pose);
        modelPool(root,'ingredient').draw(ingredientFaces(reference,pose));
    } else if(kind==='cover') {
        drawAt(modelPool(root,'contact'),[cargoShadow],pose);
        drawAt(modelPool(root,'cover'),unknownBox,pose);
    } else if(kind==='shadow') {
        drawAt(modelPool(root,'contact'),[bedShadow],pose);
        drawAt(modelPool(root,'cargo-contact'),[cargoShadow],{...pose,x:pose.x+56,z:10});
    } else {
        const a=actor(root);
        if(kind==='pallet') {
            drawAt(a.shadow,[bedShadow],pose);
            a.pallet.draw(palletFaces(pose));
        } else drawActor(a,pose,item,kind==='loaded'?1:0);
    }
    return root;
}
