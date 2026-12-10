import { config } from './config.mjs';

export const ink = '#111';
export const shades = ['#f8f8f8', '#ddd', '#bbb'];
export function project([x,y,z], camera = config.projection) {
    return [camera.x + (x + camera.skew * y) * camera.scale, camera.y + (camera.depth * y - z) * camera.scale];
}
export function place([x,y,z], world) {
    const c = Math.cos(world.angle ?? 0), s = Math.sin(world.angle ?? 0);
    return [world.x + x*c - y*s, world.y + x*s + y*c, world.z + z];
}
export const face = (points, fill, stroke = ink, width = .75) => ({points, fill, stroke, width});
export const line = (points, stroke = ink, width = .9) => ({points, fill:'none', stroke, width, line:true});
export function box(x,y,z,w,d,h, colors = shades) {
    const a=[x,y,z], b=[x+w,y,z], c=[x+w,y+d,z], e=[x,y+d,z];
    const top = p => [p[0],p[1],p[2]+h];
    return [
        face([top(a),top(b),top(c),top(e)], colors[0]),
        face([a,b,top(b),top(a)], colors[1]), face([b,c,top(c),top(b)], colors[2]),
        face([c,e,top(e),top(c)], colors[1]), face([e,a,top(a),top(e)], colors[2]),
    ];
}
export function oval(x,y,z,rx,ry,count=16) {
    return Array.from({length:count}, (_,i) => {
        const a = i/count*Math.PI*2;
        return [x+rx*Math.cos(a), y+ry*Math.sin(a), z];
    });
}
export function loft(rings, colors = shades, smooth = false) {
    const result = [face(rings.at(-1),colors[0],smooth?'none':ink)];
    for (let j=1;j<rings.length;j++) {
        rings[j].forEach((p,i) => {
            const next=(i+1)%rings[j].length;
            const tone = i >= rings[j].length/2 ? 1 : (i%rings[j].length < rings[j].length/3 ? 0 : 2);
            result.push(face([rings[j-1][i],rings[j-1][next],rings[j][next],p],colors[tone],smooth?'none':ink));
        });
    }
    return result;
}
export function extrude(outline,z,height,colors=shades) {
    return loft([outline.map(([x,y])=>[x,y,z]),outline.map(([x,y])=>[x,y,z+height])],colors);
}
export function transform(model, pose) {
    return model.map(({points,...style}) => ({...style, points:points.map(p=>place(p,pose))}));
}
export function depth(f) {
    return f.points.reduce((sum,[x,y,z])=>sum-config.projection.skew*x+y+config.projection.depth*z,0)/f.points.length;
}
export const sortFaces = faces => faces.sort((a,b)=>depth(a)-depth(b));
export function svg(tag, attrs={}) {
    const node=document.createElementNS('http://www.w3.org/2000/svg',tag);
    for(const [key,value] of Object.entries(attrs)) node.setAttribute(key,value);
    return node;
}
export function pointsAttr(points) {
    return points.map(p=>project(p).map(n=>n.toFixed(1)).join(',')).join(' ');
}
// Polylines also serve as polygons when closed. Pools are grown once and reused.
export class FacePool {
    constructor(group) { this.group=group; this.nodes=[]; }
    draw(faces) {
        faces.forEach(({points,fill,stroke,width,line:open},i)=>{
            let node=this.nodes[i];
            if(!node) {
                node=svg('path',{'stroke-linejoin':'round','stroke-linecap':'round'});
                this.group.append(node);
                this.nodes[i]=node;
            }
            const coords=pointsAttr(points).split(' ');
            node.setAttribute('d','M'+coords.join(' L')+(open?'':' Z'));
            if(node.getAttribute('fill')!==fill) node.setAttribute('fill',fill);
            if(node.getAttribute('stroke')!==stroke) node.setAttribute('stroke',stroke);
            if(node.getAttribute('stroke-width')!==String(width)) node.setAttribute('stroke-width',width);
            node.removeAttribute('display');
        });
        for(let i=faces.length;i<this.nodes.length;i++) this.nodes[i].setAttribute('display','none');
    }
}
