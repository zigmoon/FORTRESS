/* Fortress CMS — hero cube.
   A real 3D cube rendered on a canvas: perspective projection, per-face
   lighting, centroid depth sorting and one Fortress gate mark engraved in ink on
   the front face. No dependency, no WebGL, no external script (strict CSP).

   The cube is anchored at the centre of its box and answers the pointer; it
   does not drift, float or parallax. Yaw is clamped to a window where the front
   face stays clearly dominant, which keeps the mark squarely on its own plane
   instead of letting it collapse into a sliver.

   Framing is measured, not guessed: the projection is sampled over the whole
   reachable rotation range and one scale is derived from it, so the cube can
   never be clipped whatever the pointer does. The loop stops as soon as the
   cube has settled, so a resting hero costs nothing. */
(() => {
    'use strict';

    const canvas = document.querySelector('[data-cube]');
    if (!canvas || !canvas.getContext) {
        return;
    }

    const fallback = document.querySelector('[data-cube-fallback]');
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    /* ------------------------------------------------------------ geometry */

    const V = [
        [-0.5, -0.5, 0.5], [0.5, -0.5, 0.5], [0.5, 0.5, 0.5], [-0.5, 0.5, 0.5],
        [-0.5, -0.5, -0.5], [0.5, -0.5, -0.5], [0.5, 0.5, -0.5], [-0.5, 0.5, -0.5],
    ];

    /* One mark on the whole cube, engraved on the front face. Yaw is clamped
       under 45deg, so the front face is always the most camera-facing one and
       the mark stays readably on its plane. One mark, one colour: ink. */
    const FACES = [
        { idx: [0, 1, 2, 3], tone: 'front', mark: true },
        { idx: [4, 7, 6, 5], tone: 'back', mark: false },
        { idx: [1, 5, 6, 2], tone: 'side', mark: false },
        { idx: [4, 0, 3, 7], tone: 'side', mark: false },
        { idx: [3, 2, 6, 7], tone: 'top', mark: false },
        { idx: [4, 5, 1, 0], tone: 'bottom', mark: false },
    ];

    /* Ink needs a plane light enough to read on. A near-black tint would swallow
       it, so the mark flips to a light ink only when the contrast is impossible,
       never as a decoration. */
    const INK_FLOOR = 62;

    /* The gate mark, in the 24x24 space of the logo. */
    const GATE = [
        [[4, 9], [4, 4.5], [8.5, 4.5], [8.5, 7], [15.5, 7], [15.5, 4.5], [20, 4.5], [20, 9]],
        [[4, 9], [4, 19.5], [20, 19.5], [20, 9]],
        [[9.5, 19.5], [9.5, 15], [14.5, 15], [14.5, 19.5]],
    ];

    /**
     * An orthonormal frame per face, computed once in cube space — never from
     * the projected normal. Two reasons: the mark must turn with its face
     * (otherwise it slides across the plane as the cube turns), and each face
     * needs its own "up" so the logo is never mirrored on the opposite side.
     **/
    const FACE_FRAMES = FACES.map((face) => {
        const [a, b, c] = face.idx.map((i) => V[i]);
        const u = [b[0] - a[0], b[1] - a[1], b[2] - a[2]];
        const v = [c[0] - a[0], c[1] - a[1], c[2] - a[2]];
        let n = [u[1] * v[2] - u[2] * v[1], u[2] * v[0] - u[0] * v[2], u[0] * v[1] - u[1] * v[0]];
        const nl = Math.hypot(n[0], n[1], n[2]) || 1;
        n = [n[0] / nl, n[1] / nl, n[2] / nl];

        /* The top and the bottom have no natural upright: use the front edge so
           the gate stays aligned with the rest of the cube. */
        const refUp = Math.abs(n[1]) > 0.9 ? [0, 0, n[1] > 0 ? -1 : 1] : [0, 1, 0];
        let right = [
            refUp[1] * n[2] - refUp[2] * n[1],
            refUp[2] * n[0] - refUp[0] * n[2],
            refUp[0] * n[1] - refUp[1] * n[0],
        ];
        const rl = Math.hypot(right[0], right[1], right[2]) || 1;
        right = [right[0] / rl, right[1] / rl, right[2] / rl];
        const up = [
            n[1] * right[2] - n[2] * right[1],
            n[2] * right[0] - n[0] * right[2],
            n[0] * right[1] - n[1] * right[0],
        ];

        return {
            face,
            n,
            right,
            up,
            /* Centre of the plane, half a unit out along its own normal. */
            center: [n[0] * 0.5, n[1] * 0.5, n[2] * 0.5],
        };
    });

    /* Camera distance in cube units: 4.2 keeps perspective gentle. */
    const CAMERA = 4.2;

    /* Free space, as fractions of the canvas: the bottom band is the shadow. */
    const PAD = { x: 0.07, top: 0.09, bottom: 0.20 };

    /* Rest pose, and the window the pointer and the drag can reach. Yaw stays
       under 45deg so the front face is always the most camera-facing one: that
       is what keeps the gate mark on one plane. */
    const YAW_REST = -0.34;
    const PITCH_REST = -0.22;
    const YAW_RANGE = 0.36;
    const PITCH_RANGE = 0.55;
    const ROLL_RANGE = 0.16;
    const YAW_MIN = -0.72;
    const YAW_MAX = 0.06;
    const PITCH_LIMIT = 0.9;
    const ROLL_LIMIT = 0.16;

    const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
    const clampYaw = (value) => clamp(value, YAW_MIN, YAW_MAX);

    const rotY = (p, a) => {
        const c = Math.cos(a);
        const s = Math.sin(a);
        return [p[0] * c + p[2] * s, p[1], -p[0] * s + p[2] * c];
    };
    const rotX = (p, a) => {
        const c = Math.cos(a);
        const s = Math.sin(a);
        return [p[0], p[1] * c - p[2] * s, p[1] * s + p[2] * c];
    };
    const rotZ = (p, a) => {
        const c = Math.cos(a);
        const s = Math.sin(a);
        return [p[0] * c - p[1] * s, p[0] * s + p[1] * c, p[2]];
    };

    /* --------------------------------------------------------------- colour */

    const hexToRgb = (hex) => {
        const value = (hex || '').trim().replace('#', '');
        const full = value.length === 3 ? value.split('').map((c) => c + c).join('') : value;
        const num = parseInt(full, 16);
        return Number.isNaN(num) ? [10, 102, 255] : [(num >> 16) & 255, (num >> 8) & 255, num & 255];
    };

    /* Read the accent from the canvas, not from <html>: the tint layer sets
       --accent on <body>, so :root keeps the default and the cube would stay
       blue while the rest of the site turned emerald. */
    const accent = hexToRgb(getComputedStyle(canvas).getPropertyValue('--accent'));

    /* One colour, five planes. Every face is the accent and nothing else: the
       top is lifted towards white because it catches the light, the bottom is
       deepened because it sits in its own shade. `k` scales the accent, `white`
       mixes it towards white — no grey, no white plane, so the cube reads as a
       single blue solid rather than a box with a plaster lid. */
    const PALETTE = {
        front: { k: 1.00, white: 0.00 },
        side: { k: 0.78, white: 0.06 },
        top: { k: 1.00, white: 0.30 },
        bottom: { k: 0.56, white: 0.00 },
        back: { k: 0.44, white: 0.00 },
    };

    /** Final colour of a plane, lighting factor included. */
    const planeColor = (tone, factor) => {
        const plane = PALETTE[tone] || PALETTE.front;
        return [0, 1, 2].map((i) => {
            const value = accent[i] * plane.k * factor;
            return Math.max(0, Math.min(255, Math.round(value * (1 - plane.white) + 255 * plane.white)));
        });
    };
    const rgbOf = (c) => `rgb(${c[0]}, ${c[1]}, ${c[2]})`;
    /* Perceived brightness, 0–255. Used to decide whether ink can still be read
       on the plane, or whether the tint has made the contrast impossible. */
    const brightness = (c) => 0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2];

    const LIGHT = (() => {
        const v = [-0.32, 0.74, 0.59];
        const len = Math.hypot(v[0], v[1], v[2]);
        return [v[0] / len, v[1] / len, v[2] / len];
    })();

    /* ---------------------------------------------------------------- state */

    let width = 0;
    let height = 0;
    let dpr = 1;

    let yaw = YAW_REST;
    let pitch = PITCH_REST;
    let roll = 0;
    let targetYaw = YAW_REST;
    let targetPitch = PITCH_REST;
    let targetRoll = 0;

    let last = 0;
    /* Scheduler state: `pending` guards against stacking frames, `sequence`
       invalidates a stale watchdog when a new step is requested. */
    let pending = false;
    let sequence = 0;

    /* The shadow lives in its own element: it has to sit exactly under the
       projected silhouette, and a DOM node can be positioned from the same
       numbers without keeping an animation alive. */
    const shadowEl = document.querySelector('[data-cube-shadow]');

    /* Computed by measureLayout(); guarantees the cube always fits. */
    const view = { scale: 1, cx: 0, cy: 0 };

    const spin = (p) => rotZ(rotX(rotY(p, yaw), pitch), roll);

    /**
     * Sample the projection over the whole reachable rotation range, then pick
     * the largest scale that keeps every corner inside the padded box. Using a
     * fixed, pre-computed scale (rather than a per-frame fit) means the cube
     * never breathes while it turns.
     */
    const measureLayout = () => {
        const padX = width * PAD.x;
        const padTop = height * PAD.top;
        const padBottom = height * PAD.bottom;

        let maxX = 0.001;
        let maxY = 0.001;
        const yawSteps = 26;
        const pitchSteps = 20;
        const rollSteps = 4;

        for (let yi = 0; yi <= yawSteps; yi += 1) {
            const yw = YAW_MIN + (yi / yawSteps) * (YAW_MAX - YAW_MIN);
            for (let pi = 0; pi <= pitchSteps; pi += 1) {
                const pt = -PITCH_LIMIT + (pi / pitchSteps) * PITCH_LIMIT * 2;
                for (let ri = 0; ri <= rollSteps; ri += 1) {
                    const rl = -ROLL_LIMIT + (ri / rollSteps) * ROLL_LIMIT * 2;
                    for (const vertex of V) {
                        const r = rotZ(rotX(rotY(vertex, yw), pt), rl);
                        const k = CAMERA / (CAMERA - r[2]);
                        if (Math.abs(r[0] * k) > maxX) maxX = Math.abs(r[0] * k);
                        if (Math.abs(r[1] * k) > maxY) maxY = Math.abs(r[1] * k);
                    }
                }
            }
        }

        const boxW = Math.max(40, width - padX * 2);
        const boxH = Math.max(40, height - padTop - padBottom);
        view.scale = Math.min(boxW / (2 * maxX), boxH / (2 * maxY));
        view.cx = width / 2;
        view.cy = padTop + boxH / 2;
    };

    /* ---------------------------------------------------------------- render */

    const draw = () => {
        ctx.clearRect(0, 0, width, height);

        const cx = view.cx;
        const cy = view.cy;
        const toScreen = (p) => {
            const k = CAMERA / (CAMERA - p[2]);
            return [cx + p[0] * k * view.scale, cy - p[1] * k * view.scale, p[2]];
        };

        const points = V.map(spin);
        const screen = points.map(toScreen);

        /* Base footprint (y = -0.5) drives the shadow: it is the part touching
           the ground, so the ellipse can never look detached from the cube. */
        let fxMin = Infinity;
        let fxMax = -Infinity;
        let lowest = -Infinity;
        for (let i = 0; i < screen.length; i += 1) {
            const p = screen[i];
            if (p[1] > lowest) lowest = p[1];
            if (i === 0 || i === 1 || i === 4 || i === 5) {
                if (p[0] < fxMin) fxMin = p[0];
                if (p[0] > fxMax) fxMax = p[0];
            }
        }

        const footprint = Math.max(6, fxMax - fxMin);
        const shadowX = (fxMin + fxMax) / 2;
        const shadowMain = Math.min(lowest + height * 0.026, height - 4);
        const rx = Math.min(footprint * 0.62, width * 0.4);
        const ry = Math.max(4, Math.min(rx * 0.23, height * 0.05));

        if (shadowEl) {
            /* Offsets from the canvas centre: .stage-visual may be wider than the
               canvas (the canvas is centred in it), so absolute px from its left
               edge would shift the shadow sideways on every breakpoint. */
            shadowEl.style.setProperty('--shadow-dx', `${(shadowX - width / 2).toFixed(1)}px`);
            shadowEl.style.setProperty('--shadow-dy', `${(shadowMain - height / 2).toFixed(1)}px`);
            shadowEl.style.setProperty('--shadow-w', `${(rx * 2).toFixed(1)}px`);
            shadowEl.style.setProperty('--shadow-h', `${(ry * 2).toFixed(1)}px`);
        }

        /* Depth sort on the centroid, never on a single corner: sorting by the
           first vertex reorders faces at certain angles and one plane is then
           painted over the one in front of it. */
        const visible = [];
        FACE_FRAMES.forEach((frame, frameIndex) => {
            const face = frame.face;
            const [a, b, c] = face.idx.map((i) => points[i]);
            const u = [b[0] - a[0], b[1] - a[1], b[2] - a[2]];
            const v = [c[0] - a[0], c[1] - a[1], c[2] - a[2]];
            const n = [u[1] * v[2] - u[2] * v[1], u[2] * v[0] - u[0] * v[2], u[0] * v[1] - u[1] * v[0]];
            const len = Math.hypot(n[0], n[1], n[2]) || 1;
            n[0] /= len; n[1] /= len; n[2] /= len;
            if (n[2] <= 0) {
                return;
            }
            let z = 0;
            for (const i of face.idx) {
                z += points[i][2];
            }
            const lambert = Math.max(0, n[0] * LIGHT[0] + n[1] * LIGHT[1] + n[2] * LIGHT[2]);
            const shade = 0.74 + 0.32 * lambert;
            visible.push({
                face,
                frame,
                frameIndex,
                normalZ: n[2],
                z: z / face.idx.length,
                poly: face.idx.map((i) => screen[i]),
                color: planeColor(face.tone, shade),
            });
        });

        visible.sort((p, q) => p.z - q.z);

        const trace = (poly) => {
            ctx.beginPath();
            ctx.moveTo(poly[0][0], poly[0][1]);
            for (let i = 1; i < poly.length; i += 1) {
                ctx.lineTo(poly[i][0], poly[i][1]);
            }
            ctx.closePath();
        };

        /* Pass 1 — fills. Each face is stroked with its own colour right after
           being filled: two antialiased polygons sharing an edge always leave a
           hairline of background between them, which reads as a crack in the
           cube at shallow angles. */
        ctx.lineJoin = 'round';
        for (const item of visible) {
            trace(item.poly);
            ctx.fillStyle = rgbOf(item.color);
            ctx.fill();
            ctx.strokeStyle = rgbOf(item.color);
            ctx.lineWidth = 2.5;
            ctx.stroke();
        }

        /* Pass 2 — facet edges. Ink at low alpha, never white: a white rule
           lifts the cube off its blue planes and reads as a wireframe drawn on
           top of the solid instead of a change of plane. The plane colour
           already separates the faces, so the rule only closes the geometry. */
        ctx.lineJoin = 'miter';
        for (const item of visible) {
            trace(item.poly);
            ctx.strokeStyle = 'rgba(11, 13, 16, 0.12)';
            ctx.lineWidth = 1;
            ctx.stroke();
        }

        /* Pass 3 — the gate mark, once, on the front face. It is drawn last so
           no neighbouring plane can paint over it, and from the frame computed
           in cube space, so it is engraved in its plane: it turns with the cube
           and never slides across the surface.

           Full strength whatever the angle: an opacity ramp made the logo
           arrive gradually as the face turned into view, which read as the mark
           fading in and out instead of being printed on the surface. */
        ctx.lineJoin = 'miter';
        ctx.lineCap = 'butt';
        for (const item of visible) {
            if (!item.face.mark) {
                continue;
            }
            const frame = item.frame;
            /* The gate drawing spans 16 of the 24 logo units. */
            const MARK = 0.84;
            const localAt = (gx, gy) => {
                const u = 0.5 + (gx / 24 - 0.5) * MARK;
                const v = 0.5 + (0.5 - gy / 24) * MARK;
                const du = u - 0.5;
                const dv = v - 0.5;
                return [
                    frame.center[0] + frame.right[0] * du + frame.up[0] * dv,
                    frame.center[1] + frame.right[1] * du + frame.up[1] * dv,
                    frame.center[2] + frame.right[2] * du + frame.up[2] * dv,
                ];
            };

            /* Ink on the blue planes. The guard only flips to light ink when the
               tint makes the contrast impossible (a near-black theme), never as
               a style choice. */
            const ink = brightness(item.color) >= INK_FLOOR;
            /* A light stroke on a dark ground blooms: the eye spreads it and it
               reads heavier than the same stroke inverted. So the fallback light
               mark is drawn thinner to carry the same optical weight. */
            ctx.strokeStyle = ink ? 'rgba(11, 13, 16, 0.86)' : 'rgba(255, 255, 255, 0.84)';
            /* About 7% of the rendered logo width, close to the stroke weight of
               the flat logo (3.4 units for a 38-unit gate). */
            ctx.lineWidth = Math.max(ink ? 1.1 : 0.9, view.scale * 0.05 * (ink ? 1 : 0.78));

            for (const line of GATE) {
                ctx.beginPath();
                line.forEach((point, index) => {
                    const p = toScreen(spin(localAt(point[0], point[1])));
                    if (index === 0) {
                        ctx.moveTo(p[0], p[1]);
                    } else {
                        ctx.lineTo(p[0], p[1]);
                    }
                });
                ctx.stroke();
            }
        }
    };

    /* -------------------------------------------------------------- animate */

    const settled = () => Math.abs(yaw - targetYaw) < 0.0006
        && Math.abs(pitch - targetPitch) < 0.0006
        && Math.abs(roll - targetRoll) < 0.0006;

    const schedule = () => {
        if (pending) {
            return;
        }
        pending = true;
        const token = sequence + 1;
        sequence = token;
        let fired = false;
        let watchdog = 0;
        const handle = window.requestAnimationFrame((time) => {
            if (fired) {
                return;
            }
            fired = true;
            window.clearTimeout(watchdog);
            if (token === sequence) {
                step(time);
            }
        });
        /* requestAnimationFrame is suspended while the tab is in the background
           and in some embedded webviews. Without this watchdog the cube would
           simply stop answering the pointer there, so a timer takes over when
           no frame is delivered. */
        watchdog = window.setTimeout(() => {
            if (fired) {
                return;
            }
            fired = true;
            window.cancelAnimationFrame(handle);
            if (token === sequence) {
                step(performance.now());
            }
        }, 72);
    };

    const step = (time) => {
        pending = false;
        /* Not clamped to a frame: after a lull (background tab, throttled
           webview) the elapsed time is real, so the cube must already be on its
           target rather than crawl towards it. */
        const delta = last === 0 ? 16 : Math.min(1000, time - last);
        last = time;

        const ease = 1 - Math.pow(0.00002, delta / 1000);
        yaw += (targetYaw - yaw) * ease;
        pitch += (targetPitch - pitch) * ease;
        roll += (targetRoll - roll) * ease;

        if (settled()) {
            /* Land exactly on the target, then go idle: a resting hero must not
               keep a timer or a frame loop alive. */
            yaw = targetYaw;
            pitch = targetPitch;
            roll = targetRoll;
            draw();
            last = 0;
            return;
        }
        draw();
        schedule();
    };

    const kick = () => {
        if (!pending) {
            last = 0;
            schedule();
        }
    };

    const resize = () => {
        const rect = canvas.getBoundingClientRect();
        dpr = Math.min(2, window.devicePixelRatio || 1);
        width = Math.max(120, Math.round(rect.width));
        height = Math.max(120, Math.round(rect.height));
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        measureLayout();
        draw();
    };

    /* --------------------------------------------------------------- events */

    const reset = () => {
        targetYaw = YAW_REST;
        targetPitch = PITCH_REST;
        targetRoll = 0;
        kick();
    };

    if (finePointer && !reduceMotion) {
        const stage = canvas.closest('.hero') || canvas.parentElement || canvas;
        let dragging = false;

        const follow = (event) => {
            /* While dragging, the canvas handler owns the rotation. */
            if (dragging) {
                return;
            }
            const box = stage.getBoundingClientRect();
            const m = 40;
            if (event.clientX < box.left - m || event.clientX > box.right + m
                || event.clientY < box.top - m || event.clientY > box.bottom + m) {
                reset();
                return;
            }
            /* A short radius: a hand movement of ~400px already covers the full
               swing, so the cube feels attached to the pointer. */
            const radiusX = Math.min(box.width * 0.5, 420);
            const radiusY = Math.min(box.height * 0.5, 320);
            const nx = clamp((event.clientX - (box.left + box.width / 2)) / radiusX, -1, 1);
            const ny = clamp((event.clientY - (box.top + box.height / 2)) / radiusY, -1, 1);

            targetYaw = clampYaw(YAW_REST + nx * YAW_RANGE);
            targetPitch = clamp(PITCH_REST + ny * PITCH_RANGE, -PITCH_LIMIT, PITCH_LIMIT);
            /* Roll makes the tilt readable; a cube turned on Y alone looks static. */
            targetRoll = clamp(-nx * ROLL_RANGE, -ROLL_LIMIT, ROLL_LIMIT);
            kick();
        };

        window.addEventListener('pointermove', follow, { passive: true });
        stage.addEventListener('pointerleave', reset);

        /* Drag to spin, for people who expect it. Clamped to the same window so
           the engraved face never turns out of sight. */
        let startX = 0;
        let startY = 0;
        let baseYaw = 0;
        let basePitch = 0;

        canvas.addEventListener('pointerdown', (event) => {
            dragging = true;
            startX = event.clientX;
            startY = event.clientY;
            baseYaw = targetYaw;
            basePitch = targetPitch;
            canvas.setPointerCapture?.(event.pointerId);
        });

        canvas.addEventListener('pointermove', (event) => {
            if (!dragging) {
                return;
            }
            targetYaw = clampYaw(baseYaw + (event.clientX - startX) * 0.006);
            targetPitch = clamp(basePitch + (event.clientY - startY) * 0.005, -PITCH_LIMIT, PITCH_LIMIT);
            targetRoll = clamp(-(event.clientX - startX) * 0.0012, -ROLL_LIMIT, ROLL_LIMIT);
            kick();
        });

        const stop = () => { dragging = false; };
        canvas.addEventListener('pointerup', stop);
        canvas.addEventListener('pointercancel', stop);
    }

    /* --------------------------------------------------------------- sizing */

    /* A backgrounded tab gets no frames, so a pose change requested just before
       hiding would be left half-applied. Redraw when the page comes back. */
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            last = 0;
            kick();
        }
    });

    /* Both hooks on purpose: ResizeObserver catches container changes that no
       window event reports, and the window event still fires when observer
       delivery is suspended (backgrounded tab, some embedded webviews). */
    if (typeof ResizeObserver === 'function') {
        new ResizeObserver(resize).observe(canvas);
    }
    window.addEventListener('resize', resize);

    if (fallback) {
        fallback.hidden = true;
    }
    if (shadowEl) {
        shadowEl.hidden = false;
    }
    canvas.hidden = false;
    resize();
})();