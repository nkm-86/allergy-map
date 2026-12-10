import {config,limits} from './config.mjs';
import {box,face,line,oval,place,sortFaces} from './geometry.mjs';
import {poseAt, modulo} from './path.mjs';

const belt=config.belt;
const p=config.pallet;
const s=config.scanner;
const trackPoint=(d,side,z)=>place([0,side,z],poseAt(d));
const turnEnd=limits.straight+Math.PI*belt.radius;
const sections=[[0,limits.straight],[limits.straight,turnEnd],[turnEnd,limits.length]];
function edge(start,end,side,z) {
    const steps=Math.max(1,Math.ceil((end-start)/14));
    return Array.from({length:steps+1},(_,i)=>trackPoint(start+(end-start)*i/steps,side,z));
}
function strip(start,end,left,right,z) {
    return [...edge(start,end,left,z),...edge(start,end,right,z).reverse()];
}
const half=belt.width/2;
export const beltSurface = strip(0,limits.length,-half,half,0);
export const beltLayers = {
    floor: [
        face(strip(30,limits.length-30,-half-9,half+9,-81),'#0000000a','none'),
        ...sortFaces([200,315,540,745].flatMap(x=>[-belt.radius,belt.radius].flatMap(y=>
            [-33,33].flatMap(offset=>box(x,y+offset,-79,14,12,62,['#eee','#ddd','#bbb']))))),
    ],
    sides: [-half,half].flatMap(side=>sections.map(([a,b])=>
        face([...edge(a,b,side,0),...edge(a,b,side,-belt.thickness).reverse()],'#d5d5d5','#777',1))),
    surface: sections.map(([a,b])=>face(strip(a,b,-half,half,0),'#f5f5f5','none')),
    rails: [-half,half].map(side=>face(strip(0,limits.length,side-1.7,side+1.7,.4),'#ddd','#666',.7)),
};
export function beltSeams(distance) {
    const shift=modulo(distance,belt.seam), seams=[];
    for(let d=shift;d<limits.length;d+=belt.seam) {
        seams.push(line([trackPoint(d,-half,0),trackPoint(d,half,0)],'#c6c6c6',.85));
    }
    return seams;
}
export const pallet = [
    ...[-p.width/2,p.width/2-10].flatMap(x=>[-p.depth/2,p.depth/2-10].flatMap(y=>box(x,y,0,10,10,4))),
    ...box(-p.width/2,-p.depth/2,4,p.width,p.depth,p.height-4,['#fff','#e5e5e5','#bcbcbc']),
    ...[-17,0,17].map(y=>line([[-p.width/2+6,y,p.height+.1],[p.width/2-6,y,p.height+.1]],'#aaa',p.slit)),
];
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
