import { HUBS, LAND, LINKS, POINTS } from './data';
import * as shaders from './shaders';

// The globe of the homepage. Plain WebGL on purpose: the scene is one sphere,
// some points and some ribbons, for a few kilobytes instead of a 3D library.
//
// The page works without it. CSS places a still picture of the same globe;
// this module reads its position, draws over it from the same angle and
// lets the picture fade out. It gives the place back to the picture when the
// device is too slow or loses its graphics context.

const START = { longitude: 8, latitude: 24 }; // the angle of the still pictures
const TURN = 0.065;                           // radians per second: a turn in about 95 s
const MAX_PIXEL_RATIO = 1.75;
const SLOW_FRAME_MS = 48;
const { D } = shaders;
const rad = Math.PI / 180;

// The two orbits of the coins: radius, lean on the screen, opening, speed.
const ORBITS = [[1.2, -17, 20, 0.1], [1.4, -13, 27, -0.065]].map(([radius, lean, open, speed]) => {
    const a = lean * rad, o = open * rad;
    return {
        speed,
        x: [radius * Math.cos(a), radius * Math.sin(a), 0],
        y: [-radius * Math.sin(a) * Math.sin(o), radius * Math.cos(a) * Math.sin(o), radius * Math.cos(o)],
    };
});

/** Column-major 3×3: a turn around the vertical axis, then a tilt towards the viewer. */
function view(yaw, tilt) {
    const [c, s, k, n] = [Math.cos(yaw), Math.sin(yaw), Math.cos(tilt), Math.sin(tilt)];
    return [c, n * s, -k * s, 0, k, n, s, -n * c, k * c];
}

const turn = (m, p) => [0, 1, 2].map(i => m[i] * p[0] + m[i + 3] * p[1] + m[i + 6] * p[2]);

function place(longitude, latitude) {
    const [a, b] = [longitude * rad, latitude * rad];
    return [Math.cos(b) * Math.sin(a), Math.sin(b), Math.cos(b) * Math.cos(a)];
}

/** Same numbers on every visit, so the globe always looks as it was designed. */
function randomiser(seed) {
    return () => {
        seed = (seed * 16807) % 2147483647;
        return seed / 2147483647;
    };
}

function landPoints() {
    const bits = atob(LAND), random = randomiser(7), golden = Math.PI * (3 - Math.sqrt(5)), points = [];
    for (let i = 0; i < POINTS; i++) {
        if (!(bits.charCodeAt(i >> 3) & (1 << (i & 7)))) continue;
        const y = 1 - 2 * (i + 0.5) / POINTS, r = Math.sqrt(1 - y * y);
        points.push(r * Math.sin(i * golden), y, r * Math.cos(i * golden), random());
    }
    return points;
}

function dustPoints(count) {
    const random = randomiser(42), points = [];
    for (let i = 0; i < count; i++) {
        const y = random() * 2 - 1, a = random() * Math.PI * 2, r = Math.sqrt(1 - y * y), radius = 1.12 + random() ** 1.6 * 1.9;
        points.push(r * Math.cos(a) * radius, y * radius, r * Math.sin(a) * radius, random());
    }
    return points;
}

/** Two triangles per step, for each line [from, to, seed]. */
function ribbons(lines, steps) {
    const corners = [];
    for (const [from, to, seed] of lines) {
        for (let i = 0; i < steps; i++) {
            for (const [step, side] of [[0, -1], [0, 1], [1, -1], [1, -1], [0, 1], [1, 1]]) {
                corners.push(...from, ...to, (i + step) / steps, side, seed);
            }
        }
    }
    return corners;
}

function layer(gl, { vertex, fragment }, layout, data) {
    const program = gl.createProgram();
    for (const [type, source] of [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, `#extension GL_OES_standard_derivatives : enable\n${fragment}`]]) {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, source);
        gl.compileShader(shader);
        gl.attachShader(program, shader);
    }
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        throw new Error(gl.getAttachedShaders(program).map(shader => gl.getShaderInfoLog(shader)).join('\n') || gl.getProgramInfoLog(program));
    }

    const buffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(data), gl.STATIC_DRAW);

    const size = Object.values(layout).reduce((sum, n) => sum + n, 0);
    const uniforms = {};
    for (let i = 0; i < gl.getProgramParameter(program, gl.ACTIVE_UNIFORMS); i++) {
        const { name, type } = gl.getActiveUniform(program, i);
        uniforms[name] = [gl.getUniformLocation(program, name), type];
    }

    return (mode, values) => {
        gl.useProgram(program);
        for (const name in uniforms) {
            const [location, type] = uniforms[name], value = values[name];
            if (type === gl.FLOAT) gl.uniform1f(location, value);
            else if (type === gl.FLOAT_VEC2) gl.uniform2fv(location, value);
            else if (type === gl.FLOAT_VEC3) gl.uniform3fv(location, value);
            else gl.uniformMatrix3fv(location, false, value);
        }
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        let offset = 0;
        for (const [name, length] of Object.entries(layout)) {
            const at = gl.getAttribLocation(program, name);
            gl.enableVertexAttribArray(at);
            gl.vertexAttribPointer(at, length, gl.FLOAT, false, size * 4, offset * 4);
            offset += length;
        }
        gl.drawArrays(mode, 0, data.length / size);
    };
}

/** Colours of the design tokens (resources/css/tokens.css), as 0–1 numbers. */
function palette() {
    const css = getComputedStyle(document.documentElement);
    const rgb = name => [1, 3, 5].map(i => Number.parseInt(css.getPropertyValue(name).trim().slice(i, i + 2), 16) / 255);
    const mix = (a, b, t) => a.map((v, i) => v + (b[i] - v) * t);
    const dark = !document.documentElement.classList.contains('light');
    const accent = rgb('--accent'), violet = rgb('--violet'), canvas = rgb('--canvas');

    return {
        uAdd: dark ? 1 : 0,
        uAccent: accent,
        uViolet: violet,
        uSpark: dark ? [1, 1, 1] : mix(accent, [0, 0, 0], 0.35),
        uDay: dark ? mix(rgb('--surface'), accent, 0.3) : mix([1, 1, 1], accent, 0.1),
        uNight: dark ? mix(canvas, [0, 0, 0], 0.25) : mix(canvas, accent, 0.24),
    };
}

/**
 * @param {HTMLElement} stage  the element that fills the hero
 * @returns {{ pause(): void, play(): void } | null}  null when WebGL is not available
 */
export function startGlobe(stage) {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl', { alpha: true, antialias: false, depth: false, powerPreference: 'low-power', failIfMajorPerformanceCaveat: true });
    if (!gl || !gl.getExtension('OES_standard_derivatives')) return null;

    const still = stage.querySelector('[data-globe-still]');
    const coins = [...stage.querySelectorAll('[data-orbit]')];
    const text = stage.parentElement.querySelector('[data-hero-text]');
    const centres = HUBS.map(([longitude, latitude]) => place(longitude, latitude));
    const random = randomiser(3);

    let layers;
    try {
        const point = { aPosition: 3, aSeed: 1 }, line = { aFrom: 3, aTo: 3, aAlong: 3 };
        layers = {
            body: layer(gl, shaders.body, { aCorner: 2 }, [-1, -1, 1, -1, -1, 1, 1, 1]),
            land: layer(gl, shaders.land, point, landPoints()),
            hubs: layer(gl, shaders.hubs, point, centres.flatMap(p => [...p, random()])),
            links: layer(gl, shaders.ribbon, line, ribbons(LINKS.map(([a, b]) => [centres[a], centres[b], random()]), 40)),
            orbits: layer(gl, shaders.ribbon, line, ribbons(ORBITS.map(orbit => [orbit.x, orbit.y, 0]), 160)),
            dust: layer(gl, shaders.dust, point, dustPoints(420)),
        };
    } catch (error) {
        console.warn('[globe]', error.message);
        return null;
    }

    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    stage.prepend(canvas);

    let colours = palette();
    let box, ratio, scene;

    function measure() {
        const around = stage.getBoundingClientRect(), globe = still.getBoundingClientRect(), words = text.getBoundingClientRect();
        const rightToLeft = document.documentElement.dir === 'rtl';
        ratio = Math.min(devicePixelRatio || 1, MAX_PIXEL_RATIO);
        box = { width: around.width, height: around.height, radius: globe.width / 2 };
        box.x = globe.left - around.left + box.radius;
        box.y = globe.top - around.top + box.radius;
        canvas.width = Math.round(box.width * ratio);
        canvas.height = Math.round(box.height * ratio);
        gl.viewport(0, 0, canvas.width, canvas.height);

        // A sphere seen in perspective looks slightly larger than its radius.
        const unit = box.radius * Math.sqrt(D * D - 1) / D;
        const edge = rightToLeft ? words.left - around.left : words.right - around.left;
        const side = x => (x / box.width * 2 - 1) * (rightToLeft ? -1 : 1);
        scene = {
            uCenter: [box.x / box.width * 2 - 1, 1 - box.y / box.height * 2],
            uScale: [unit * 2 / box.width, unit * 2 / box.height],
            uPixel: [2 / canvas.width, 2 / canvas.height],
            uText: [side(edge) - 0.12, side(edge) + 0.1, rightToLeft ? -1 : 1],
            unit,
        };
    }

    let time = 0, yaw = -START.longitude * rad, lean = [0, 0], pointer = [0, 0];

    function draw() {
        const globe = view(yaw + lean[0], START.latitude * rad + lean[1]), space = view(lean[0] * 1.6, lean[1] * 1.6);
        const common = { ...colours, ...scene, uTime: time };
        gl.clear(gl.COLOR_BUFFER_BIT);
        layers.body(gl.TRIANGLE_STRIP, common);
        layers.land(gl.POINTS, { ...common, uView: globe, uSize: Math.max(2, box.radius * 0.0118) * ratio });
        layers.links(gl.TRIANGLES, { ...common, uView: globe, uOrbit: 0, uWidth: 2.6 * ratio });
        layers.hubs(gl.POINTS, { ...common, uView: globe, uSize: 26 * ratio });
        layers.orbits(gl.TRIANGLES, { ...common, uView: space, uOrbit: 1, uWidth: 1.3 * ratio });
        layers.dust(gl.POINTS, { ...common, uView: space, uSize: 3.4 * ratio });
        coins.forEach(coin => moveCoin(coin, space));
    }

    /** The coins are ordinary HTML, so their logos and figures stay sharp. */
    function moveCoin(coin, space) {
        const { x, y, speed } = ORBITS[coin.dataset.orbit];
        const angle = Number(coin.dataset.start) * Math.PI * 2 + time * speed;
        const p = turn(space, x.map((v, i) => v * Math.cos(angle) + y[i] * Math.sin(angle)));
        const size = D / (D - p[2]);
        // From the corner of the globe's box, where CSS puts them in the still picture.
        const left = box.radius + p[0] * size * scene.unit, top = box.radius - p[1] * size * scene.unit;

        // Behind the globe, over the text or cut by the edge of the screen: fades out.
        const ray = [p[0], p[1], p[2] - D], t = -D * ray[2] / ray.reduce((sum, v) => sum + v * v, 0);
        const clear = t < 1 ? (Math.hypot(t * ray[0], t * ray[1], D + t * ray[2]) - 1.04) / 0.1 : 1;
        const across = box.x - box.radius + left;
        const fromText = ((across / box.width * 2 - 1) * scene.uText[2] - scene.uText[1]) / 0.06;
        const fromEdge = (Math.min(across, box.width - across) - 48) / 40;
        const alpha = Math.max(0, Math.min(1, clear, fromText, fromEdge)) * (0.62 + 0.38 * Math.min(1, (p[2] + 1.4) / 2));
        coin.style.transform = `translate(${left.toFixed(1)}px, ${top.toFixed(1)}px) translate(-50%, -50%) scale(${(0.72 + 0.2 * size).toFixed(3)})`;
        coin.style.opacity = alpha.toFixed(3);
    }

    let frame = 0, last = 0, paused = false, onScreen = true, frames = 0, spent = 0;

    function tick(now) {
        const step = last ? now - last : 16;
        last = now;

        // Drawn by the processor instead of a graphics card: keep the picture.
        if (frames < 60 && step < 1000) {
            spent += step;
            if (++frames === 60 && spent / 60 > SLOW_FRAME_MS) return stop();
        }

        const seconds = Math.min(step, 50) / 1000;
        time += seconds;
        yaw += TURN * seconds * Math.min(1, time / 3); // starts still, like the picture
        lean = lean.map((v, i) => v + (pointer[i] - v) * Math.min(1, seconds * 2.5));
        draw();
        frame = requestAnimationFrame(tick);
    }

    function update() {
        cancelAnimationFrame(frame);
        last = 0;
        if (!paused && onScreen && !document.hidden) frame = requestAnimationFrame(tick);
    }

    const size = new ResizeObserver(() => { measure(); draw(); });
    const visible = new IntersectionObserver(([entry]) => { onScreen = entry.isIntersecting; update(); });
    const events = new AbortController();
    const on = (target, name, run) => target.addEventListener(name, run, { passive: true, signal: events.signal });

    function stop() {
        cancelAnimationFrame(frame);
        events.abort();
        size.disconnect();
        visible.disconnect();
        stage.removeAttribute('data-live');
        canvas.remove();
        coins.forEach(({ style }) => { style.transform = style.opacity = ''; });
        stage.dispatchEvent(new Event('globe-stopped'));
    }

    on(document, 'visibilitychange', update);
    on(globalThis, 'theme-changed', () => { colours = palette(); draw(); });
    on(canvas, 'webglcontextlost', stop);
    on(stage.parentElement, 'pointermove', event => {
        if (event.pointerType === 'mouse') pointer = [(event.clientX / innerWidth - 0.5) * 0.16, (event.clientY / innerHeight - 0.5) * 0.1];
    });

    measure();
    draw();
    size.observe(stage);
    visible.observe(stage);
    stage.dataset.live = '';
    update();

    return {
        pause() { paused = true; update(); },
        play() { paused = false; update(); },
    };
}
