import {limits} from './config.mjs';
import {createScene} from './scene.mjs';
import {crossings} from './path.mjs';

const select = selector => document.querySelector(selector);
export const catalog = JSON.parse(select('#conveyor-data').textContent);
const host = select('#conveyor-scene');
const scene = createScene();
host.replaceChildren(scene.root);

const speed = select('#conveyor-speed');
const status = select('#reading-status');
const result = select('#reading-detail');
const detailLink = result.querySelector('.conveyor-reading-link');
const toggle = select('#conveyor-play');
const motion = matchMedia('(prefers-reduced-motion: reduce)');
let distance = 0;
let latest = null;
let shownIndex = null;
let playing = !motion.matches;
let visible = !('IntersectionObserver' in window);
let request = 0;
let lastClock = 0;
select('#conveyor-controls').hidden = false;

function renderInfo(scanning) {
    const label = scanning !== null ? '読み取り中' : latest === null ? '読み取り待機中' : '読み取り完了';
    const next = label + (latest === null ? '' : `　${String(latest + 1).padStart(2,'0')} / ${String(catalog.length).padStart(2,'0')}`);
    if (status.textContent !== next) status.textContent = next;
    if (latest === shownIndex) return;
    shownIndex = latest;
    result.hidden = latest === null;
    if (latest === null) return;
    const item = catalog[latest];
    result.querySelector('img').src = item.icon;
    result.querySelector('h2').textContent = item.name;
    result.querySelector('.reading-kind').textContent = item.category;
    result.querySelector('.reading-foods').textContent = item.foods;
    if (detailLink) detailLink.dataset.alternateAllergen = item.code;
    if (!motion.matches) result.animate([{opacity:.35},{opacity:1}],{duration:220});
}

function render() {
    const {scanning} = scene.draw(distance, catalog);
    renderInfo(scanning);
}

function tick(now) {
    request = 0;
    if (lastClock) {
        const next = distance + Math.min((now - lastClock) / 1000, .12) * Number(speed?.value ?? 1) * limits.speed;
        for (const event of crossings(distance, next)) latest = event.index;
        distance = next;
        render();
    }
    lastClock = now;
    schedule();
}

function schedule() {
    const running = playing && visible && !document.hidden && !select('.hero-opening[open]');
    const label = playing ? '一時停止' : '再生';
    if (toggle.textContent !== label) toggle.textContent = label;
    if (running && !request) request = requestAnimationFrame(tick);
    if (!running) {
        cancelAnimationFrame(request);
        request = 0;
        lastClock = 0;
    }
}

toggle.addEventListener('click', () => { playing = !playing; schedule(); });
if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; schedule(); });
    observer.observe(host);
}
select('.hero-opening')?.addEventListener('close', schedule);
document.addEventListener('visibilitychange', schedule);
motion.addEventListener('change', () => { if (motion.matches) { playing = false; schedule(); } });
render();
schedule();
