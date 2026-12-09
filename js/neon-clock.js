import * as THREE from 'three';

const SIZE = 160;
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 20);
camera.position.set(0, 0, 3.4);
camera.lookAt(0, 0, 0);

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setSize(SIZE, SIZE);
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
const clockContainer = document.getElementById('neon-clock-container');
clockContainer.appendChild(renderer.domElement);

scene.add(new THREE.AmbientLight(0x1a1a2e, 2.5));
const frontLight = new THREE.PointLight(0x00eeff, 2.4, 8);
frontLight.position.set(0, 0, 3);
scene.add(frontLight);
const pinkLight = new THREE.PointLight(0xff44ff, 1.5, 6);
pinkLight.position.set(-1.5, 1.5, 2);
scene.add(pinkLight);

const clockGroup = new THREE.Group();
scene.add(clockGroup);

const discGeo = new THREE.CylinderGeometry(1.0, 1.0, 0.12, 128);
const discMat = new THREE.MeshPhysicalMaterial({
    color: 0x070d1e, metalness: 0.8, roughness: 0.2,
    emissive: 0x000822, emissiveIntensity: 1,
});
const disc = new THREE.Mesh(discGeo, discMat);
disc.rotation.x = Math.PI / 2;
clockGroup.add(disc);

const rimGeo = new THREE.TorusGeometry(1.0, 0.055, 32, 128);
const rimMat = new THREE.MeshPhysicalMaterial({
    color: 0x334455, metalness: 1.0, roughness: 0.15,
});
clockGroup.add(new THREE.Mesh(rimGeo, rimMat));

const neonRingGeo = new THREE.TorusGeometry(1.04, 0.035, 32, 200);
const neonRingMat = new THREE.MeshStandardMaterial({
    color: 0x00ffff, emissive: 0x00ffff, emissiveIntensity: 2.5,
    transparent: true, opacity: 0.95,
});
const neonRing = new THREE.Mesh(neonRingGeo, neonRingMat);
neonRing.position.z = 0.05;
clockGroup.add(neonRing);

const innerNeonGeo = new THREE.TorusGeometry(0.85, 0.022, 32, 200);
const innerNeonMat = new THREE.MeshStandardMaterial({
    color: 0x16ff49, emissive: 0xeeff1d, emissiveIntensity: 2.0,
    transparent: true, opacity: 0.1,
});
const innerNeon = new THREE.Mesh(innerNeonGeo, innerNeonMat);
innerNeon.position.z = 0.055;
clockGroup.add(innerNeon);

for (let i = 0; i < 60; i++) {
    const angle = (i / 60) * Math.PI * 2;
    const isHour = i % 5 === 0;
    const isQuarter = i % 15 === 0;
    const r = 0.90;
    const x = Math.sin(angle) * r;
    const y = Math.cos(angle) * r;

    if (isQuarter) {
        const geo = new THREE.CapsuleGeometry(0.025, 0.09, 8, 8);
        const mat = new THREE.MeshStandardMaterial({
            color: 0xffcc55, emissive: 0xffaa00, emissiveIntensity: 1.8,
        });
        const m = new THREE.Mesh(geo, mat);
        m.position.set(x, y, 0.08);
        m.rotation.z = -angle;
        clockGroup.add(m);
    } else if (isHour) {
        const geo = new THREE.CapsuleGeometry(0.018, 0.055, 8, 8);
        const mat = new THREE.MeshStandardMaterial({
            color: 0x88ddff, emissive: 0x0088ff, emissiveIntensity: 1.4,
        });
        const m = new THREE.Mesh(geo, mat);
        m.position.set(x, y, 0.07);
        m.rotation.z = -angle;
        clockGroup.add(m);
    } else {
        const geo = new THREE.SphereGeometry(0.010, 8, 8);
        const mat = new THREE.MeshStandardMaterial({
            color: 0xf837ff, emissive: 0x40ffe5, emissiveIntensity: 0.9,
        });
        const m = new THREE.Mesh(geo, mat);
        m.position.set(x * 0.98, y * 0.98, 0.065);
        clockGroup.add(m);
    }
}

function makeHand(baseWidth, tipWidth, height, depth, color, emissive, emissInt) {
    const shape = new THREE.Shape();
    shape.moveTo(-baseWidth / 2, 0);
    shape.lineTo(baseWidth / 2, 0);
    shape.lineTo(tipWidth / 2, height);
    shape.lineTo(-tipWidth / 2, height);
    shape.closePath();
    const extrudeSettings = { depth, bevelEnabled: false };
    const geo = new THREE.ExtrudeGeometry(shape, extrudeSettings);
    const mat = new THREE.MeshPhysicalMaterial({
        color, metalness: 0.7, roughness: 0.2, emissive, emissiveIntensity: emissInt,
    });
    return new THREE.Mesh(geo, mat);
}

const hourHand = makeHand(0.11, 0.015, 0.50, 0.045, 0x88aaff, 0x2255bb, 1.0);
hourHand.position.z = 0.10;
clockGroup.add(hourHand);

const minuteHand = makeHand(0.07, 0.010, 0.74, 0.04, 0xaaddff, 0x33aadd, 1.0);
minuteHand.position.z = 0.11;
clockGroup.add(minuteHand);

const secondGroup = new THREE.Group();
secondGroup.position.z = 0.12;
clockGroup.add(secondGroup);

const secFwdShape = new THREE.Shape();
secFwdShape.moveTo(-0.018, 0);
secFwdShape.lineTo(0.018, 0);
secFwdShape.lineTo(0.003, 0.80);
secFwdShape.lineTo(-0.003, 0.80);
secFwdShape.closePath();
const secFwdGeo = new THREE.ExtrudeGeometry(secFwdShape, { depth: 0.03, bevelEnabled: false });
secFwdGeo.translate(0, 0, 0);
const secMat = new THREE.MeshStandardMaterial({
    color: 0xff3333, emissive: 0xff1100, emissiveIntensity: 2.5,
});
secondGroup.add(new THREE.Mesh(secFwdGeo, secMat));

const secBkShape = new THREE.Shape();
secBkShape.moveTo(-0.018, 0);
secBkShape.lineTo(0.018, 0);
secBkShape.lineTo(0.012, -0.22);
secBkShape.lineTo(-0.012, -0.22);
secBkShape.closePath();
const secBkGeo = new THREE.ExtrudeGeometry(secBkShape, { depth: 0.03, bevelEnabled: false });
secBkGeo.translate(0, 0, 0);
const secBkMat = new THREE.MeshStandardMaterial({
    color: 0xff6600, emissive: 0xff4400, emissiveIntensity: 2.0,
});
secondGroup.add(new THREE.Mesh(secBkGeo, secBkMat));

const centerGeo = new THREE.SphereGeometry(0.075, 32, 32);
const centerMat = new THREE.MeshPhysicalMaterial({
    color: 0xffcc44, emissive: 0xffaa00, emissiveIntensity: 2.0,
    metalness: 0.9, roughness: 0.1,
});
const centerCap = new THREE.Mesh(centerGeo, centerMat);
centerCap.position.z = 0.125;
clockGroup.add(centerCap);

const glassGeo = new THREE.CylinderGeometry(0.97, 0.97, 0.03, 128);
const glassMat = new THREE.MeshStandardMaterial({
    color: 0xffffff, transparent: true, opacity: 0.09,
    metalness: 0.1, roughness: 0.05,
});
const glass = new THREE.Mesh(glassGeo, glassMat);
glass.rotation.x = Math.PI / 2;
glass.position.z = 0.13;
glass.renderOrder = 2;
clockGroup.add(glass);

const ncpCanvas = document.createElement('canvas');
ncpCanvas.width = 256;
ncpCanvas.height = 64;
const ctx = ncpCanvas.getContext('2d');
ctx.clearRect(0, 0, ncpCanvas.width, ncpCanvas.height);
ctx.font = 'bold 80px "Courier New", monospace';
ctx.textAlign = 'center';
ctx.textBaseline = 'middle';
ctx.shadowColor = '#ff2222';
ctx.shadowBlur = 10;
ctx.fillStyle = '#4cff37';
ctx.fillText('N C P', 128, 32);
const ncpTexture = new THREE.CanvasTexture(ncpCanvas);
const planeGeo = new THREE.PlaneGeometry(0.65, 0.16);
const planeMat = new THREE.MeshBasicMaterial({
    map: ncpTexture, transparent: true, side: THREE.DoubleSide,
});
const ncpPlane = new THREE.Mesh(planeGeo, planeMat);
ncpPlane.position.set(0, 0.35, 0.062);
ncpPlane.renderOrder = 1;
clockGroup.add(ncpPlane);

function updateHands() {
    const now = new Date();
    const fmt = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Tehran',
        hour: '2-digit', minute: '2-digit', second: '2-digit',
        hour12: false,
    }).formatToParts(now);
    const h = parseInt(fmt.find(p => p.type === 'hour').value) % 12;
    const m = parseInt(fmt.find(p => p.type === 'minute').value);
    const s = parseInt(fmt.find(p => p.type === 'second').value);
    const ms = now.getMilliseconds();
    hourHand.rotation.z = -((h + m / 60) / 12) * Math.PI * 2;
    minuteHand.rotation.z = -((m + s / 60) / 60) * Math.PI * 2;
    secondGroup.rotation.z = -((s + ms / 1000) / 60) * Math.PI * 2;
}

let cTargetRotX = 0, cTargetRotY = 0;
let cCurrentRotX = 0, cCurrentRotY = 0;
let cLastX = 0, cLastY = 0;
let cIsPointerDown = false;

function onPointerMove(cx, cy) {
    if (cIsPointerDown) {
        const dx = (cx - cLastX) * 0.012;
        const dy = (cy - cLastY) * 0.012;
        cTargetRotX = Math.max(-0.5, Math.min(0.5, cCurrentRotX + dy));
        cTargetRotY = Math.max(-0.5, Math.min(0.5, cCurrentRotY + dx));
        cLastX = cx;
        cLastY = cy;
    } else {
        const rect = clockContainer.getBoundingClientRect();
        const nx = ((cx - rect.left) / rect.width - 0.5) * 2;
        const ny = ((cy - rect.top) / rect.height - 0.5) * 2;
        cTargetRotX = ny * 0.22;
        cTargetRotY = nx * 0.22;
    }
}

clockContainer.addEventListener('mousedown', e => {
    cIsPointerDown = true;
    cLastX = e.clientX;
    cLastY = e.clientY;
});
window.addEventListener('mouseup', () => { cIsPointerDown = false; });
clockContainer.addEventListener('mousemove', e => onPointerMove(e.clientX, e.clientY));
clockContainer.addEventListener('mouseleave', () => {
    if (!cIsPointerDown) { cTargetRotX = 0; cTargetRotY = 0; }
});
clockContainer.addEventListener('touchstart', e => {
    cIsPointerDown = true;
    cLastX = e.touches[0].clientX;
    cLastY = e.touches[0].clientY;
}, { passive: true });
clockContainer.addEventListener('touchmove', e => {
    onPointerMove(e.touches[0].clientX, e.touches[0].clientY);
}, { passive: true });
clockContainer.addEventListener('touchend', () => { cIsPointerDown = false; });

new ResizeObserver(() => {
    const s = Math.min(clockContainer.clientWidth, clockContainer.clientHeight);
    renderer.setSize(s, s);
}).observe(clockContainer);

function animateClock(time) {
    requestAnimationFrame(animateClock);
    const t = time * 0.001;

    const ease = cIsPointerDown ? 0.25 : 0.08;
    cCurrentRotX += (cTargetRotX - cCurrentRotX) * ease;
    cCurrentRotY += (cTargetRotY - cCurrentRotY) * ease;
    clockGroup.rotation.x = cCurrentRotX;
    clockGroup.rotation.y = cCurrentRotY;

    frontLight.intensity = 2.0 + Math.sin(t * 1.8) * 0.4;
    pinkLight.intensity = 1.3 + Math.sin(t * 2.3 + 1) * 0.3;
    neonRingMat.emissiveIntensity = 2.2 + Math.sin(t * 2.1) * 0.5;
    innerNeonMat.emissiveIntensity = 1.8 + Math.sin(t * 1.7 + 2) * 0.4;

    neonRing.rotation.z += 0.002;
    innerNeon.rotation.z -= 0.003;

    updateHands();
    renderer.render(scene, camera);
}
animateClock(0);
