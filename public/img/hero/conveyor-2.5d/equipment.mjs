import {config,limits} from './config.mjs';
import {box,depth,face,line,oval,place,project,sortFaces,transform} from './geometry.mjs';
import {poseAt, modulo} from './path.mjs';

const belt=config.belt;
const p=config.pallet;
const s=config.scanner;
const trackPoint=(d,side,z)=>place([0,side,z],poseAt(d));
const turnEnd=limits.straight+Math.PI*belt.radius;
const sections=[[0,limits.straight],[limits.straight,turnEnd],[turnEnd,limits.length]];
function edge(start,end,side,z) {
    const points=[trackPoint(start,side,z)];
    for(const [from,to] of sections) {
        const a=Math.max(start,from), b=Math.min(end,to);
        if(b<=a) continue;
        const steps=from===limits.straight?Math.ceil((b-a)/4):1;
        for(let i=1;i<=steps;i++) points.push(trackPoint(a+(b-a)*i/steps,side,z));
    }
    return points;
}
function strip(start,end,left,right,z) {
    return [...edge(start,end,left,z),...edge(start,end,right,z).reverse()];
}
const half=belt.width/2;
export const beltSurface = strip(0,limits.length,-half,half,0);
function beltWall(side) {
    const top=edge(0,limits.length,side,0);
    const bottom=edge(0,limits.length,side,-belt.thickness);
    const faces=[];
    let start=null;
    for(let i=0;i<top.length;i++) {
        const corners=i+1<top.length?[top[i],top[i+1],bottom[i+1],bottom[i]]:[];
        if(side<0) corners.reverse();
        if(corners.length && frontFacing({points:corners})) {
            start ??= i;
        } else if(start!==null) {
            const rim=bottom.slice(start,i+1);
            faces.push(face([...top.slice(start,i+1),...rim.slice().reverse()],'#d5d5d5','none'));
            faces.push(line(rim,'#777',.9));
            start=null;
        }
    }
    return faces;
}
const floorZ=-81;
const floorFootprint=strip(44,limits.length-44,-half-4,half+4,floorZ);
const supportWidth=14, supportDepth=12;
const supports=[200,315,540,745].flatMap(x=>
    [-belt.radius,belt.radius].flatMap(y=>
        [-33,33].map(offset=>[x+supportWidth/2,y+offset+supportDepth/2])));
// A single outer leg supports the front half of the bend between the straight runs.
supports.push(trackPoint(limits.straight+(turnEnd-limits.straight)*.62,37,floorZ));
const supportFaces=sortFaces(supports.flatMap(([x,y])=>
    box(x-supportWidth/2,y-supportDepth/2,floorZ,supportWidth,supportDepth,
        -belt.thickness+2-floorZ,['#eee','#ddd','#bbb']).slice(1).filter(frontFacing)));
export const beltLayers = {
    floor: [
        face(floorFootprint,'var(--site-background, #e9e2d2)','none'),
        face(floorFootprint,'#00000007','none'),
        ...supports.map(([x,y])=>face(oval(x,y,floorZ,10,8),'#11111112','none')),
        ...supportFaces,
    ],
    sides: [-half,half].flatMap(beltWall),
    surface: [face(beltSurface,'#f5f5f5','none')],
    rails: [-half,half].map(side=>line(edge(0,limits.length,side,0),'#777',1.1)),
};
export function beltSeams(distance) {
    const shift=modulo(distance,belt.seam), seams=[];
    for(let d=shift;d<limits.length;d+=belt.seam) {
        seams.push(line([trackPoint(d,-half,0),trackPoint(d,half,0)],'#c6c6c6',.85));
    }
    return seams;
}
const footHeight = 4;
const footWidth = 12;
const footDepth = 11;
const footInset = 4;
const feet = [-p.width/2+footInset,p.width/2-footInset-footWidth].flatMap(x=>
    [-p.depth/2+footInset,p.depth/2-footInset-footDepth].map(y=>
        box(x,y,0,footWidth,footDepth,footHeight,['#eee','#ccc','#ccc']).slice(1)));
const [deckTop,...deckSides] = box(-p.width/2,-p.depth/2,footHeight,p.width,p.depth,p.height-footHeight,['#fff','#ddd','#ddd']);
const slits = [-.3,0,.3].map(offset=>{
    const y=p.depth*offset;
    return line([[-p.width/2+8,y,p.height],[p.width/2-8,y,p.height]],'#999',p.slit);
});

function frontFacing(surface) {
    const [a,b,c] = surface.points.map(point=>project(point));
    return (b[0]-a[0])*(c[1]-a[1])-(b[1]-a[1])*(c[0]-a[0])>.01;
}

export function palletFaces(pose) {
    const supports = feet.map(foot=>{
        const faces=transform(foot,pose);
        const order=faces.reduce((total,side)=>total+depth(side),0)/faces.length;
        return {order,faces:sortFaces(faces.filter(frontFacing))};
    }).sort((a,b)=>a.order-b.order).flatMap(foot=>foot.faces);
    const sides = sortFaces(transform(deckSides,pose).filter(frontFacing));
    // The deck occludes the feet, and its slits always remain on the top plane.
    return [...supports,...sides,...transform([deckTop,...slits],pose)];
}
const b=config.box;
const mark = [
    line([[-7,b.depth/2+.2,23],[-5,b.depth/2+.2,27],[3,b.depth/2+.2,27],[6,b.depth/2+.2,23],[5,b.depth/2+.2,20],[0,b.depth/2+.2,16],[0,b.depth/2+.2,13]],'#111',1.65),
    line([[0,b.depth/2+.2,9],[0,b.depth/2+.2,8.5]],'#111',1.8),
];
export const unknownBox = [
    ...box(-b.width/2,-b.depth/2,0,b.width,b.depth,b.height,['#fff','#e9e9e9','#d0d0d0']),
    line([[-b.width/2,b.depth/2+.15,32],[b.width/2,b.depth/2+.15,32]],'#aaa',.8),
    ...mark,
    ...mark.map(markFace=>({...markFace,points:markFace.points.map(([x,y,z])=>[-x,-y,z])})),
];
const y=-belt.radius, x=s.x-s.depth/2, h=s.clearHeight, w=s.clearWidth/2;
export const scannerLayers = {
    back: sortFaces([
        ...box(x,y-w-s.wall,0,s.depth,s.wall,h,['#eee','#e2e2e2','#bfbfbf']),
        face([[x,y-w,0],[x+s.depth,y-w,0],[x+s.depth,y+w,0],[x,y+w,0]],'#00000013','none'),
    ]),
    front: sortFaces([
        ...[x,x+s.depth-s.wall].flatMap(side=>box(side,y+w,0,s.wall,s.wall,h,['#efefef','#e3e3e3','#bcbcbc'])),
        ...box(x,y-w-s.wall,h,s.depth,s.clearWidth+2*s.wall,11,['#fff','#dedede','#bbb']),
        line([[x+14,y+w+s.wall+.15,h+5],[x+s.depth-14,y+w+s.wall+.15,h+5]],'#aaa',.85),
    ]),
};
export function indicator(active,complete) {
    const color=active?'#111':complete?'#777':'#bbb';
    return line([[s.x-5,y+w+s.wall+.3,h+5],[s.x+7,y+w+s.wall+.3,h+5]],color,2.9);
}
export const scannerAperture = [
    [x,y-w,0],[x+s.depth,y-w,0],[x+s.depth,y+w,0],[x+s.depth,y+w,h],
    [x+s.depth,y-w,h],[x,y-w,h],[x,y+w,h],[x,y+w,0],
];
// The beam quad itself stays inside the clear opening in world space.
export function scanBeam(progress) {
    const at=s.x+s.scanStart+(s.scanEnd-s.scanStart)*progress;
    return [
        face([[at,y-w,1],[at,y+w,1],[at,y+w,h],[at,y-w,h]],'#11111110','none'),
        line([[at,y-w,1],[at,y+w,1]],'#555',1.25),
    ];
}
export const contactShadow = (rx,ry,z=.08) => face(oval(0,0,z,rx,ry,20),'#11111117','none');
