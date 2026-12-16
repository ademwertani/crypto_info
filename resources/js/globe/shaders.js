// The camera stands at distance D on the z axis and the globe has radius 1.
// Nothing needs a depth buffer: what is behind the globe is worked out exactly
// (see `seen`), which also gives smooth edges without multisampling.
export const D = 4.2;

const COMMON = `
precision highp float;
const float D = ${D.toFixed(1)};
uniform vec2 uCenter, uScale, uPixel;
uniform float uTime, uAdd;
uniform vec3 uAccent, uViolet, uSpark, uText;

vec2 project(vec3 p) { return uCenter + p.xy * D / (D - p.z) * uScale; }

// 0 when the globe stands between the camera and p.
float seen(vec3 p) {
    vec3 v = p - vec3(0., 0., D);
    float t = -D * v.z / dot(v, v);
    return 1. - step(t, 1.) * (1. - smoothstep(.985, 1.005, length(vec3(0., 0., D) + t * v)));
}

// Light adds up on the dark theme, and is painted like ink on the light one.
vec4 ink(vec3 color, float alpha) { return vec4(color * alpha, alpha * (1. - uAdd)); }

// Keeps the side of the text calm.
float calm(float x) { return smoothstep(uText.x, uText.y, x * uText.z); }
`;

const ROUND = `
float disc(vec2 p, float soft) { return 1. - smoothstep(1. - soft, 1., length(p * 2. - 1.)); }
`;

/** The globe itself and the light around it, on one square. */
export const body = {
    vertex: `${COMMON}
attribute vec2 aCorner;
varying vec2 vPoint;
void main() {
    vPoint = aCorner * 2.1;
    gl_Position = vec4(uCenter + vPoint * uScale * (D / sqrt(D * D - 1.)), 0., 1.);
}`,
    fragment: `${COMMON}
uniform vec3 uDay, uNight;
varying vec2 vPoint;
void main() {
    float r = length(vPoint);
    float edge = fwidth(r) * 1.2;
    float inside = 1. - smoothstep(1. - edge, 1., r);

    // Key light from the upper left, violet counter-light from the lower right.
    float side = clamp(dot(vPoint / max(r, .001), normalize(vec2(-.6, .62))) * .5 + .5, 0., 1.);
    vec3 rim = mix(uViolet, uAccent, smoothstep(.15, .75, side));

    float z = sqrt(max(0., 1. - r * r));
    float day = max(0., dot(vec3(vPoint, z), normalize(vec3(-.62, .62, .48))));
    float fresnel = pow(1. - z, 2.6);
    vec3 ground = mix(uNight, uDay, pow(day, 1.4));
    ground = mix(ground, rim, fresnel * mix(.18, .72, pow(side, 1.6)));
    ground = mix(ground, rim, exp(-(1. - r) * (1. - r) * 4900.) * smoothstep(.25, 1., side) * .8);

    float away = max(0., r - 1.);
    float halo = exp(-away * 9.) * mix(.1, .5, side * side) + exp(-away * 2.6) * mix(.03, .13, side);
    halo *= smoothstep(2.1, 1.3, r) * mix(.45, 1., uAdd);

    gl_FragColor = vec4(ground * inside, inside) + ink(rim, halo) * (1. - inside);
    // Less than one step of colour of noise, so the dark gradients show no bands.
    gl_FragColor.rgb += (fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453) - .5) / 255. * step(.002, gl_FragColor.a + gl_FragColor.b);
}`,
};

/** Land: dots that turn with the globe; a few of them shimmer like city lights. */
export const land = {
    vertex: `${COMMON}
attribute vec3 aPosition;
attribute float aSeed;
uniform mat3 uView;
uniform float uSize;
varying float vAlpha, vMix, vSpark;
void main() {
    vec3 p = uView * aPosition;
    float facing = dot(p, normalize(vec3(0., 0., D) - p));
    float light = dot(p, normalize(vec3(-.62, .62, .48))) * .5 + .5;
    float city = step(.93, aSeed);
    vSpark = city * (.55 + .45 * sin(uTime * (.6 + aSeed * 5.) + aSeed * 900.));
    vAlpha = facing > 0.
        ? smoothstep(0., .3, facing) * mix(.28, 1., smoothstep(.2, .85, light))
        : .07 * smoothstep(0., -.5, facing) * uAdd;
    vMix = smoothstep(.8, .3, light);
    gl_Position = vec4(project(p), 0., 1.);
    gl_PointSize = uSize * D / (D - p.z) * mix(.55, 1., smoothstep(0., .6, abs(facing))) * (1. + vSpark * .55);
}`,
    fragment: `${COMMON}${ROUND}
varying float vAlpha, vMix, vSpark;
void main() {
    vec3 color = mix(mix(uAccent, uViolet, vMix), uSpark, vSpark * .8);
    gl_FragColor = ink(color, vAlpha * disc(gl_PointCoord, .45));
}`,
};

/** Financial centres: a bright core and a ring that widens and fades. */
export const hubs = {
    vertex: `${COMMON}
attribute vec3 aPosition;
attribute float aSeed;
uniform mat3 uView;
uniform float uSize;
varying float vAlpha, vSeed;
void main() {
    vec3 p = uView * aPosition;
    vAlpha = smoothstep(.08, .4, dot(p, normalize(vec3(0., 0., D) - p)));
    vSeed = aSeed;
    gl_Position = vec4(project(p), 0., 1.);
    gl_PointSize = uSize;
}`,
    fragment: `${COMMON}${ROUND}
varying float vAlpha, vSeed;
void main() {
    float r = length(gl_PointCoord * 2. - 1.);
    float wave = fract(uTime * .22 + vSeed);
    float ring = smoothstep(.13, 0., abs(r - wave)) * (1. - wave) * .5;
    float core = 1. - smoothstep(.14, .24, r);
    float glow = exp(-r * 5.) * .55 * disc(gl_PointCoord, .5);
    gl_FragColor = ink(mix(uAccent, uSpark, core), vAlpha * min(1., core + glow + ring));
}`,
};

/** Links between the centres, and the orbits: ribbons a few pixels wide. */
export const ribbon = {
    vertex: `${COMMON}
attribute vec3 aFrom, aTo;
attribute vec3 aAlong; // position on the line, side, seed
uniform mat3 uView;
uniform float uOrbit, uWidth;
varying vec3 vPosition, vAlong;

vec3 line(float t) {
    if (uOrbit > .5) return aFrom * cos(t * 6.283185) + aTo * sin(t * 6.283185);
    float w = acos(clamp(dot(aFrom, aTo), -1., 1.));
    vec3 p = (sin((1. - t) * w) * aFrom + sin(t * w) * aTo) / sin(w);
    return p * (1. + (.06 + .16 * w) * sin(3.141593 * t));
}

void main() {
    vPosition = uView * line(aAlong.x);
    vAlong = aAlong;
    vec2 here = project(vPosition), next = project(uView * line(aAlong.x + .004));
    vec2 way = (next - here) / uPixel;
    vec2 across = vec2(-way.y, way.x) / max(length(way), .0001);
    gl_Position = vec4(here + across * aAlong.y * uWidth * uPixel, 0., 1.);
}`,
    fragment: `${COMMON}
uniform float uOrbit, uWidth;
varying vec3 vPosition, vAlong;
void main() {
    float across = abs(vAlong.y);
    float thread = smoothstep(1., 0., across * uWidth * .9);
    float glow = pow(1. - across, 2.);
    float alpha;
    vec3 color = mix(uAccent, uViolet, smoothstep(-.4, .9, vPosition.x - vPosition.y * .4));
    if (uOrbit > .5) {
        alpha = thread * mix(.1, .42, smoothstep(-1.4, 1.4, vPosition.z)) * calm(gl_FragCoord.x * uPixel.x - 1.);
    } else {
        // A light that travels along the link, then a pause.
        float behind = fract(uTime * .085 + vAlong.z) * 2.2 - vAlong.x;
        float trail = behind > 0. ? exp(-behind * 7.) * smoothstep(0., .015, behind) : 0.;
        alpha = thread * .34 + glow * trail * .9;
        color = mix(color, uSpark, trail * .8);
    }
    gl_FragColor = ink(color, alpha * seen(vPosition));
}`,
};

/** Dust floating around the globe, at different depths. */
export const dust = {
    vertex: `${COMMON}
attribute vec3 aPosition;
attribute float aSeed;
uniform mat3 uView;
uniform float uSize;
varying float vAlpha, vMix;
void main() {
    float turn = uTime * (.012 + .022 * aSeed);
    vec3 p = aPosition;
    p.xz = mat2(cos(turn), -sin(turn), sin(turn), cos(turn)) * p.xz;
    p.y += sin(uTime * .25 + aSeed * 40.) * .03;
    p = uView * p;
    vec2 at = project(p);
    float near = smoothstep(-2.2, 2.2, p.z);
    vAlpha = mix(.12, .75, near) * (.7 + .3 * sin(uTime * (.4 + aSeed) + aSeed * 70.)) * seen(p) * mix(.22, 1., calm(at.x));
    vMix = aSeed;
    gl_Position = vec4(at, 0., 1.);
    gl_PointSize = uSize * mix(.5, 1.5, near * near) * (.6 + aSeed * .8);
}`,
    fragment: `${COMMON}${ROUND}
varying float vAlpha, vMix;
void main() { gl_FragColor = ink(mix(uAccent, uViolet, smoothstep(.35, .65, vMix)), vAlpha * disc(gl_PointCoord, .9)); }`,
};
