import { box, face, line, loft, oval, project, sortFaces, transform } from './geometry.mjs';

const shell = ['#eee', '#c8c8c8', '#9e9e9e'];
const pale = ['#f9f9f9', '#d6d6d6', '#aeaeae'];
const rim = '#292929';
const ink = '#474747';

// Round authored points in model space. Closing the curve is part of the
// mesh, so the same curves are projected at every pallet heading.
function round(points, closed = true, passes = 2) {
    for (let pass = 0; pass < passes; pass++) {
        const next = closed ? [] : [points[0]];
        const count = closed ? points.length : points.length - 1;
        for (let index = 0; index < count; index++) {
            const a = points[index];
            const b = points[(index + 1) % points.length];
            next.push(a.map((value, i) => .75 * value + .25 * b[i]));
            next.push(a.map((value, i) => .25 * value + .75 * b[i]));
        }
        if (!closed) next.push(points.at(-1));
        points = next;
    }
    return points;
}

const curve = (points, color = ink, width = 1.45) => line(round(points, false), color, width);
const atHeight = (points, z, scale = 1) => points.map(([x, y]) => [x * scale, y * scale, z]);
const over = shape => ({...shape, over: true});
const closeSeam = shape => ({...shape, stroke:shape.fill, width:.55});

function relief(points, height, colors = shell, bottom = 0) {
    const rounded = round(points, true, 1);
    const top = atHeight(rounded, height);
    return [
        ...loft([atHeight(rounded, bottom, .86), top], colors, true).slice(1).map(closeSeam),
        face(top, colors[0], rim, 1.35),
    ];
}

function egg() {
    const profile = round([[0, 8], [1, 11], [5, 15], [12, 17], [19, 16], [26, 12], [32, 7], [35, 2]], false);
    // Sample the smoothed profile to keep the moving mesh compact.
    const rings = profile.filter((_, i) => i % 3 === 0 || i === profile.length - 1);
    return loft(rings.map(([z, r]) => oval(0, 0, z, r, r * .92, 16)), pale, true).map(closeSeam);
}

function milk() {
    const cream = ['#fff', '#e3e3e3', '#c8c8c8'];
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
    const stem = over(curve([[-26,-13,0],[-16,-7,4],[-3,-2,9],[12,3,15],[24,7,23]], rim, 2));
    const grains = [stem];
    for (const [x,y,z] of [[-9,-4,6],[0,-1,9],[9,2,12],[17,5,16]]) {
        for (const side of [-1, 1]) {
            const kernel = [[0,0],[1,5],[6,10],[13,11],[11,6],[6,2]]
                .map(([dx,dy]) => [x+dx,y+side*dy]);
            grains.push(...relief(kernel, z+5, pale, z));
            grains.push(over(curve([[x+2,y+side*2,z+5.2],[x+6,y+side*5,z+5.2],[x+10,y+side*8,z+5.2]],ink,1.05)));
        }
    }
    grains.push(...relief([[19,5],[22,1],[27,5],[30,11],[24,11],[20,8]],23,pale,16));
    // Give the stem a higher upward tilt so the paired grains still read
    // as an ear when the tray turns toward the camera.
    return grains.map(shape=>({...shape,
        points:shape.points.map(([x,y,z])=>[x,y-.37*x,z*1.47+.09*(x+26)]),
    }));
}

function shrimp() {
    const body = [[-17,-8],[-11,-16],[3,-19],[16,-15],[24,-7],[25,2],[20,10],
        [12,16],[2,17],[-7,14],[-11,8],[-7,5],[-1,9],[7,8],[13,3],[13,-3],
        [8,-7],[-3,-7],[-12,-5],[-22,-4]];
    const tail = [[-10,10],[-22,5],[-26,6],[-22,13],[-27,17],[-24,21],[-15,18],[-8,14]];
    return [
        ...relief(tail,7,shell),
        ...relief(body,11,pale),
        ...[
            [[2,-18],[1,-13],[0,-7]],[[12,-16],[10,-11],[8,-7]],[[21,-10],[16,-7],[13,-3]],
            [[24,-1],[18,0],[13,3]],[[20,8],[15,6],[11,6]],[[13,14],[9,10],[7,9]],[[3,16],[2,12],[0,9]],
        ].map(points=>over(curve(atHeight(points,11.2),ink,1.45))),
        over(curve([[-12,-13,11],[-19,-19,10],[-28,-20,7]],rim,1.6)),
        over(curve([[-14,-10,11],[-22,-13,10],[-30,-12,6]],rim,1.35)),
        over(face(oval(-11,-11,11.3,1.55,1.55,10),rim,'none')),
    ];
}

function crab() {
    const shapes = [];
    for (const side of [-1, 1]) {
        for (const [y,length] of [[-1,28],[5,28],[10,25]]) {
            const leg = [[10,y],[17,y-2],[length-4,y+2],[length,y+9],[length-2,y+10],[length-7,y+5],[12,y+3]]
                .map(([x,py])=>[side*x,py]);
            shapes.push(...relief(leg,5,shell));
        }
        const claw = [[12,-5],[16,-12],[17,-19],[22,-23],[27,-22],[29,-18],[24,-17],
            [21,-14],[25,-13],[30,-15],[29,-9],[26,-6],[21,-6],[17,-3]].map(([x,y])=>[side*x,y]);
        shapes.push(...relief(claw,10,pale,3));
    }
    shapes.push(...relief([[-19,0],[-15,-8],[-7,-12],[7,-12],[15,-8],[19,0],[16,9],[7,14],[-7,14],[-16,9]],15,shell,3));
    shapes.push(over(curve([[-11,-3,15.3],[-7,-8,15.3],[6,-8,15.3],[11,-3,15.3]],ink,1.4)));
    return shapes;
}

function buckwheat() {
    const bowl = loft([
        oval(1,1,0,11,9,16),oval(1,1,3,13,10,16),
        oval(1,1,11,20,16,16),oval(1,1,19,23,18,16),
    ],pale,true);
    return [
        ...bowl,
        over(face(oval(1,1,19.15,23,18,24),'#aaa',rim,1.6)),
        over(face(oval(1,1,19.35,19.8,14.6,24),'#ddd',ink,1.05)),
        ...[-8,-3,2,7].map(y=>over(curve([[-14,y,19.6],[-8,y-3,19.6],[-1,y+2,19.6],[6,y-2,19.6],[13,y+1,19.6]],ink,1.6))),
        ...[0,4].map(offset=>over(curve([[4,-1+offset,21],[15,-7+offset,27],[27,-14+offset,35]],rim,2.1))),
    ];
}

function peanut() {
    const outline = [[-28,-6],[-23,-12],[-14,-14],[-8,-11],[-4,-6],[3,-6],[10,-11],
        [22,-10],[27,-5],[27,5],[21,11],[12,12],[5,8],[0,5],[-5,7],[-11,13],[-21,13],[-27,7]];
    return [
        ...relief(outline,14,shell),
        over(curve([[-23,0,14.2],[-13,-2,14.2],[-6,0,14.2],[3,0,14.2],[12,-1,14.2],[22,0,14.2]],rim,1.55)),
        ...[-20,-14,10,17,22].map(x=>over(curve([[x-3,-6,14.3],[x+2,-1,14.3],[x,4,14.3],[x-2,7,14.3]],ink,1.25))),
    ];
}

function walnut() {
    const outline = [[-1,-21],[7,-20],[13,-15],[17,-13],[22,-7],[22,0],[20,4],
        [22,9],[16,17],[9,17],[5,22],[-3,22],[-7,19],[-14,18],[-20,12],[-19,7],
        [-23,1],[-21,-7],[-17,-10],[-16,-15],[-9,-17]];
    return [
        ...relief(outline,19,shell),
        over(curve([[0,-19,19.3],[-4,-13,19.3],[-2,-6,19.3],[3,0,19.3],[-3,8,19.3],[1,15,19.3],[0,20,19.3]],rim,2.1)),
        ...[-1,1].flatMap(side=>[
            over(curve([[side*8,-15,19.25],[side*10,-10,19.25],[side*7,-5,19.25],[side*13,0,19.25],[side*10,7,19.25],[side*13,10,19.25]],ink,1.45)),
            over(curve([[side*6,9,19.25],[side*7,13,19.25],[side*5,16,19.25]],ink,1.15)),
        ]),
    ];
}

function cashew() {
    const outline = [[-26,-6],[-23,-15],[-15,-21],[-7,-21],[-3,-17],[-4,-11],[-12,-5],
        [-13,0],[-9,6],[-1,9],[6,6],[13,1],[21,2],[26,7],[25,13],[19,19],[9,22],
        [-3,21],[-13,18],[-22,11],[-26,3]];
    return [
        ...relief(outline,14,pale),
        over(curve([[-19,-12,14.2],[-22,-3,14.2],[-19,6,14.2],[-13,12,14.2],[-3,16,14.2],[7,16,14.2],[17,11,14.2]],ink,1.55)),
    ];
}

const catalog = { egg, milk, wheat, shrimp, crab, buckwheat, peanut, walnut, cashew };

// For the egg, trace only the silhouette of the rotated mesh. Stroking
// individual mesh faces would add grid lines across the shell.
function silhouette(points) {
    const projected = points.map(point => ({point, xy:project(point)})).sort((a,b)=>a.xy[0]-b.xy[0] || a.xy[1]-b.xy[1]);
    const cross = (a,b,c) => (b.xy[0]-a.xy[0])*(c.xy[1]-a.xy[1])-(b.xy[1]-a.xy[1])*(c.xy[0]-a.xy[0]);
    const half = ordered => {
        const hull=[];
        for (const vertex of ordered) {
            while(hull.length>=2 && cross(hull.at(-2),hull.at(-1),vertex)<=0) hull.pop();
            hull.push(vertex);
        }
        return hull.slice(0,-1);
    };
    const outline=[...half(projected),...half([...projected].reverse())].map(vertex=>vertex.point);
    return line([...outline,outline[0]],rim,1.6);
}

export function ingredientFaces(asset, pose) {
    const surfaces=sortFaces(transform(asset.surfaces,pose));
    const detail=transform(asset.details,pose);
    if(asset.profile) detail.push(silhouette(transform([{points:asset.profile}],pose)[0].points));
    return [...surfaces,...detail];
}

// The existing world-yaw and pallet contact contract remains shared by all ingredients.
export const ingredientAssets = Object.fromEntries(Object.entries(catalog).map(([id,make])=>{
    const faces=make(), coords=faces.flatMap(f=>f.points);
    const bounds=Array.from({length:3},(_,axis)=>[Math.min(...coords.map(p=>p[axis])),Math.max(...coords.map(p=>p[axis]))]);
    return [id,{
        id, faces, origin:[0,0,0], contactZ:0, bounds,
        surfaces:faces.filter(f=>!f.over), details:faces.filter(f=>f.over),
        profile:id==='egg' ? [...new Map(coords.map(p=>[p.join(','),p])).values()] : null,
        size:bounds.map(([min,max])=>max-min),
        scale:1, rotation:'world-yaw',
        shadow:[Math.min(25,(bounds[0][1]-bounds[0][0])*.43),Math.min(20,(bounds[1][1]-bounds[1][0])*.43)],
    }];
}));
