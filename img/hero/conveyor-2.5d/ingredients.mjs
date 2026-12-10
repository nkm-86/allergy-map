import { box, extrude, face, line, loft, oval, transform } from './geometry.mjs';

const cream=['#fff','#e3e3e3','#c8c8c8'];
const nut=['#eee','#d1d1d1','#aaa'];
const ellipse=(x,y,r,d)=>oval(x,y,0,r,d,10).map(([a,b])=>[a,b]);
const rotate=(model,x,y,angle)=>transform(model,{x,y,z:0,angle});

function egg() {
    const rings=[[0,9],[5,14],[13,17],[21,15],[29,10],[34,4],[35,1]];
    return loft(rings.map(([z,r])=>oval(0,0,z,r,r*.94,16)),cream,true);
}
function milk() {
    return [
        ...box(-13,-12,0,26,24,30,cream),
        face([[-13,-12,30],[13,-12,30],[13,0,40],[-13,0,40]],'#fff'),
        face([[-13,12,30],[13,12,30],[13,0,40],[-13,0,40]],'#ddd'),
        face([[13,-12,30],[13,12,30],[13,0,40]],'#bbb'),
        face([[-13,-12,30],[-13,12,30],[-13,0,40]],'#ddd'),
        ...box(-13,-1,40,26,2,3,cream),
        line([[-13,12.1,9],[13,12.1,9],[13.1,-12,9]]),
        line([[-13,12.1,21],[13,12.1,21],[13.1,-12,21]]),
        line([[-3,12.1,15],[0,12.1,19],[3,12.1,15],[2,12.1,13],[-2,12.1,13],[-3,12.1,15]]),
    ];
}
function wheat() {
    const stalk=(offset)=>[
        line([[-23,offset,0],[24,offset+4,16]],'#111',1.5),
        ...Array.from({length:5},(_,i)=>{
            const x=-3+i*5,z=7+i*2;
            return [
                ...extrude(ellipse(x,offset-3,5,2.3),z,2.5,nut),
                ...extrude(ellipse(x+2,offset+4,5,2.3),z+1,2.5,cream),
            ];
        }).flat(),
    ];
    return [...stalk(-6),...stalk(6)];
}
function shrimp() {
    const body=[[0,-15],[12,-15],[22,-9],[25,0],[21,10],[11,15],[0,15],[-11,10],[-13,5],[-7,3],[-2,7],[8,8],[14,4],[15,-2],[10,-6],[1,-7],[-12,-10],[-19,-16],[-9,-15],[-6,-20]];
    return [
        ...extrude(body,0,10,cream),
        line([[4,-15,10],[3,-7,10]]),line([[14,-14,10],[10,-6,10]]),
        line([[22,-8,10],[15,-2,10]]),line([[25,1,10],[14,4,10]]),
        line([[20,10,10],[11,7,10]]),line([[11,15,10],[8,8,10]]),
        line([[-5,-14,11],[-15,-22,10],[-25,-20,6]]),
        line([[-7,-11,11],[-16,-17,9],[-26,-15,5]]),
    ];
}
function crab() {
    const claw=[[-8,-2],[-5,-7],[3,-9],[8,-6],[9,-1],[4,-3],[1,1],[5,5],[9,4],[6,9],[-1,9],[-7,6]];
    return [
        ...[-1,1].flatMap(s=>[0,1,2].flatMap(i=>extrude([[s*(10+i*2),-2+i*5],[s*(23+i),2+i*6],[s*(27-i*2),8+i*6],[s*(24-i*2),10+i*6],[s*(20+i),5+i*6],[s*(11+i*2),2+i*5]],0,3,nut))),
        ...loft([oval(0,4,3,15,11,12),oval(0,4,10,18,13,12),oval(0,4,15,13,9,12)],cream),
        ...rotate(extrude(claw,2,7,cream),-19,-10,-.75),
        ...rotate(extrude(claw,2,7,cream),19,-10,-2.4),
    ];
}
function buckwheat() {
    const groat=(x,y,r,angle)=>rotate(loft([
        oval(0,0,0,r*.6,r*.62,3),oval(0,0,8,r,r*.86,3),oval(1,0,15,1,1,3),
    ],nut),x,y,angle);
    return [...groat(-13,-5,12,.4),...groat(11,-6,12,2),...groat(0,11,13,4)];
}
function peanut() {
    const outline=[[-26,-5],[-21,-11],[-12,-13],[-4,-8],[3,-7],[10,-12],[19,-10],[25,-5],[25,5],[19,11],[11,12],[4,7],[-4,7],[-13,12],[-22,10],[-26,5]];
    return [...loft([outline.map(([x,y])=>[x*.7,y*.7,0]),outline.map(([x,y])=>[x,y,7]),outline.map(([x,y])=>[x*.86,y*.87,13])],nut,true),
        line([[-19,0,13],[-12,-2,13],[-4,1,13],[4,-1,13],[12,1,13],[20,-1,13]]),
        ...[-16,-9,9,16].map(x=>line([[x,-6,13],[x+3,0,13],[x+1,6,13]],'#666',.7)),
    ];
}
function walnut() {
    const shell=Array.from({length:16},(_,i)=>{const a=i*Math.PI/8,r=i%2?1:.9;return [20*r*Math.cos(a),18*r*Math.sin(a)];});
    return [...loft([shell.map(([x,y])=>[x*.58,y*.58,0]),shell.map(([x,y])=>[x,y,12]),shell.map(([x,y])=>[x*.65,y*.65,23])],nut,true),
        line([[0,-13,21],[-2,-6,23],[1,1,23],[-2,7,23],[0,13,21]]),
        line([[-9,-8,22],[-6,-4,23],[-8,2,23],[-6,7,22]]),
        line([[8,-8,22],[5,-4,23],[8,1,23],[6,8,22]]),
    ];
}
function cashew() {
    const outline=[[-25,-8],[-20,-16],[-11,-19],[-4,-16],[-4,-9],[-11,-4],[-10,2],[-3,7],[6,7],[12,1],[19,0],[24,5],[23,12],[17,17],[7,20],[-4,19],[-14,14],[-22,7]];
    return [...loft([outline.map(([x,y])=>[x*.92,y*.92,0]),outline.map(([x,y])=>[x,y,7]),outline.map(([x,y])=>[x*.93,y*.93,12])],cream,true),
        line([[-17,-10,12],[-19,-3,12],[-16,5,12],[-8,12,12],[4,14,12],[14,11,12]],'#666')];
}

const catalog = {
    egg, milk, wheat, shrimp, crab, buckwheat, peanut, walnut, cashew,
};
// Geometry is in pallet-local units. Dimensions are derived from authored vertices.
export const ingredientAssets = Object.fromEntries(Object.entries(catalog).map(([id,make])=>{
    const faces=make(), coords=faces.flatMap(f=>f.points);
    const bounds=Array.from({length:3},(_,axis)=>[Math.min(...coords.map(p=>p[axis])),Math.max(...coords.map(p=>p[axis]))]);
    return [id,{
        id, faces, origin:[0,0,0], contactZ:0, bounds,
        size:bounds.map(([min,max])=>max-min),
        scale:1, rotation:'world-yaw',
        shadow:[Math.min(25,(bounds[0][1]-bounds[0][0])*.43),Math.min(20,(bounds[1][1]-bounds[1][0])*.43)],
    }];
}));
