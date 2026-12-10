export const config = {
    viewport: { width: 760, height: 350 },
    projection: { x: 38, y: 187, skew: .3, depth: .53, scale: 1 },
    belt: { startX: 1050, turnX: 160, radius: 90, width: 104, thickness: 19, seam: 17 },
    pallet: { width: 68, depth: 54, height: 12, slit: 1.2 },
    box: { width: 49, depth: 42, height: 40 },
    scanner: { x: 443, depth: 116, clearWidth: 92, clearHeight: 73, wall: 12, scanStart: 42, scanEnd: -25, revealDistance: 37, clearance: 5 },
    cycleSeconds: 63,
    carriers: 9,
};

export function measurements(c = config) {
    const straight = c.belt.startX - c.belt.turnX;
    const length = 2 * straight + Math.PI * c.belt.radius;
    const gate = c.belt.startX - c.scanner.x;
    return {
        straight, length, spacing: length / c.carriers, speed: length / c.cycleSeconds,
        enter: gate - c.scanner.depth / 2,
        scan: gate - c.scanner.scanStart,
        reveal: gate - c.scanner.scanEnd,
        exit: gate + c.scanner.depth / 2,
        reset: length - c.pallet.width,
    };
}

export const limits = measurements();
