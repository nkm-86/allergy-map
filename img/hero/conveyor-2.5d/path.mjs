import { config, limits } from './config.mjs';
export const modulo = (n,size) => ((n%size)+size)%size;
export function poseAt(distance, c=config, m=limits) {
    const {startX,turnX,radius}=c.belt;
    if(distance<m.straight) return {x:startX-distance,y:-radius,z:0,angle:-Math.PI};
    const bend=distance-m.straight;
    if(bend<Math.PI*radius) {
        const a=bend/radius;
        return {x:turnX-radius*Math.sin(a),y:-radius*Math.cos(a),z:0,angle:Math.PI-a};
    }
    return {x:turnX+bend-Math.PI*radius,y:radius,z:0,angle:0};
}
export function stateAt(d,m=limits,c=config) {
    if(d>=m.reset) return 'RESET';
    if(d<m.enter) return 'UNKNOWN';
    if(d<m.scan) return 'ENTERING';
    if(d<m.reveal) return 'SCANNING';
    if(d<m.reveal+c.scanner.revealDistance) return 'REVEALING';
    return 'REVEALED';
}
export function crossings(from,to,count=config.carriers,m=limits) {
    const events=[];
    for(let index=0;index<count;index++) {
        const first=m.reveal-index*m.spacing;
        for(let n=Math.floor((from-first)/m.length)+1; first+n*m.length<=to; n++) {
            events.push({index,at:first+n*m.length});
        }
    }
    return events.sort((a,b)=>a.at-b.at);
}
