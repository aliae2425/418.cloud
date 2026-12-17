// Axonométrie du hero de la maquette, en Three.js : trois panneaux de 418
// en volume, debout sur une grande grille, vus en projection orthographique
// (pas de perspective : c'est une axonométrie). Les faces avant sont des
// faux panneaux dessinés sur un canvas, en attendant les vraies captures.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/RoundedBoxGeometry.js';

const NUIT = 0x232631;
const lent = matchMedia('(prefers-reduced-motion: reduce)').matches;

// --- Les faces avant : un faux panneau 418 dessiné en 2D -------------------------
function face(titre, onglets, sorte) {
  const L = 600, H = 800, c = document.createElement('canvas');
  c.width = L; c.height = H;
  const g = c.getContext('2d');
  const rect = (x, y, l, h, r, couleur) => { g.fillStyle = couleur; g.beginPath(); g.roundRect(x, y, l, h, r); g.fill(); };

  rect(0, 0, L, H, 0, '#23272F');
  // Barre de titre.
  g.fillStyle = '#F3F3F3'; g.font = '900 30px "Segoe UI Black", "Arial Black", sans-serif'; g.fillText('418', 28, 50);
  g.font = '600 26px "Segoe UI", sans-serif'; g.fillText('· ' + titre, 92, 50);
  [0, 1, 2].forEach(i => rect(L - 100 + i * 26, 30, 16, 16, 8, '#3A3F4B'));
  rect(0, 78, L, 2, 0, '#444A57');
  // Onglets du rail.
  onglets.forEach((o, i) => {
    const x = 24 + i * 170;
    if (i === 0) rect(x - 8, 98, 160, 46, 10, 'rgba(0,120,212,.35)');
    rect(x + 6, 114, 16, 16, 4, i === 0 ? '#0078D4' : '#4A5160');
    g.fillStyle = i === 0 ? '#FFFFFF' : '#B0B0B0'; g.font = '500 24px "Segoe UI", sans-serif'; g.fillText(o, x + 32, 130);
  });
  rect(0, 162, L, 2, 0, '#444A57');

  if (sorte === 'grille') {
    for (let i = 0; i < 8; i++) {
      const x = 28 + (i % 2) * 278, y = 188 + Math.floor(i / 2) * 140, t = (i * 47) % 360;
      const d = g.createLinearGradient(x, y, x + 262, y + 124);
      d.addColorStop(0, `hsl(${t} 30% 45%)`); d.addColorStop(1, `hsl(${t} 25% 28%)`);
      rect(x, y, 262, 124, 14, d);
    }
  } else {
    rect(28, 188, L - 56, 38, 19, '#2C313A');
    for (let i = 0; i < 9; i++) {
      const y = 246 + i * 52;
      rect(28, y, L - 56, 40, 10, '#2C313A');
      rect(44, y + 12, 16, 16, 4, i % 2 ? '#0078D4' : '#4A5160');
      rect(76, y + 16, 140 + ((i * 53) % 220), 8, 4, '#55607A');
      rect(L - 140, y + 16, 90, 8, 4, '#3D4350');
    }
  }
  // Boutons du pied.
  rect(L - 280, H - 76, 110, 44, 10, '#383D48');
  rect(L - 156, H - 76, 128, 44, 10, '#0078D4');

  const tex = new THREE.CanvasTexture(c);
  tex.colorSpace = THREE.SRGBColorSpace;
  tex.anisotropy = 8;
  return tex;
}

// --- La scène ------------------------------------------------------------------------
export function axonometrie(hote) {
  const rendu = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  rendu.setPixelRatio(Math.min(devicePixelRatio, 2));
  rendu.shadowMap.enabled = true;
  rendu.shadowMap.type = THREE.PCFSoftShadowMap;
  hote.append(rendu.domElement);

  const scene = new THREE.Scene();
  // Le brouillard fond la grande grille dans la nuit de la page.
  scene.fog = new THREE.Fog(NUIT, 26, 52);

  // Caméra orthographique en vue isométrique (même angle sur les trois axes).
  const camera = new THREE.OrthographicCamera();
  camera.position.set(14, 11, 14);
  camera.lookAt(0, 1.4, 0);

  scene.add(new THREE.AmbientLight(0xbfd6ff, 1.1));
  const soleil = new THREE.DirectionalLight(0xffffff, 2.2);
  soleil.position.set(6, 12, 4);
  soleil.castShadow = true;
  soleil.shadow.mapSize.set(2048, 2048);
  Object.assign(soleil.shadow.camera, { left: -8, right: 8, top: 8, bottom: -8 });
  soleil.shadow.radius = 6;
  scene.add(soleil);
  // Un contre-jour bleu, pour détacher les tranches des panneaux.
  const bleu = new THREE.PointLight(0x0078d4, 60, 20);
  bleu.position.set(-4, 4, -5);
  scene.add(bleu);

  // La grande grille au sol, et un sol qui ne montre que les ombres.
  // Grande grille, cases d'une unité (un panneau fait 3 × 4).
  const grille = new THREE.GridHelper(64, 64, 0x4a90d9, 0x3a4a66);
  grille.material.transparent = true;
  grille.material.opacity = 0.9;
  scene.add(grille);
  const sol = new THREE.Mesh(new THREE.PlaneGeometry(64, 64), new THREE.ShadowMaterial({ opacity: 0.45 }));
  sol.rotation.x = -Math.PI / 2;
  sol.position.y = 0.001;
  sol.receiveShadow = true;
  scene.add(sol);

  // Trois panneaux en volume : du fond (Matériaux) vers l'avant (Export).
  const tranche = new THREE.MeshStandardMaterial({ color: 0x2c313a, roughness: 0.55, metalness: 0.25 });
  const panneaux = [
    ['Matériaux', ['Liste', 'Édition'], 'grille'],
    ['Renommer', ['Nommage', 'Aperçu'], 'liste'],
    ['Export', ['Jeux', 'Feuilles'], 'liste'],
  ].map(([titre, onglets, sorte], n) => {
    const avant = new THREE.MeshStandardMaterial({ map: face(titre, onglets, sorte), roughness: 0.6, metalness: 0.05 });
    // Faces de la boîte : +x, -x, +y, -y, +z (l'avant), -z.
    const boite = new THREE.Mesh(
      new RoundedBoxGeometry(3, 4, 0.22, 4, 0.08),
      [tranche, tranche, tranche, tranche, avant, tranche],
    );
    boite.castShadow = true;
    boite.position.set(n * 0.9 - 0.9, 2.15, n * 1.8 - 1.8);
    boite.userData.n = n;
    scene.add(boite);
    return boite;
  });

  // Taille : le cadre du hero, en gardant l'axonométrie entière à l'écran.
  function dimensionner() {
    const l = hote.clientWidth, h = hote.clientHeight, zoom = 4.3;
    const r = l / h;
    Object.assign(camera, { left: -zoom * r, right: zoom * r, top: zoom, bottom: -zoom });
    camera.updateProjectionMatrix();
    rendu.setSize(l, h);
  }
  new ResizeObserver(dimensionner).observe(hote);
  dimensionner();

  // La souris incline la scène ; au survol, les panneaux s'écartent.
  let visee = { x: 0, y: 0 }, ecart = 0, ecartVise = 0;
  hote.addEventListener('pointermove', e => {
    const b = hote.getBoundingClientRect();
    visee = { x: (e.clientX - b.left) / b.width - 0.5, y: (e.clientY - b.top) / b.height - 0.5 };
    ecartVise = 1;
  });
  hote.addEventListener('pointerleave', () => { visee = { x: 0, y: 0 }; ecartVise = 0; });

  const pivot = new THREE.Group();
  scene.add(pivot);
  const horloge = new THREE.Clock();
  rendu.setAnimationLoop(() => {
    const t = horloge.getElapsedTime();
    ecart += (ecartVise - ecart) * 0.06;
    scene.rotation.y += ((visee.x * 0.35) - scene.rotation.y) * 0.05;
    panneaux.forEach(p => {
      const n = p.userData.n;
      p.position.z = (n - 1) * (1.8 + ecart * 0.9);
      p.position.x = (n - 1) * (0.9 + ecart * 0.3);
      p.position.y = 2.15 + (lent ? 0 : Math.sin(t * 0.9 + n * 1.3) * 0.08);
    });
    rendu.render(scene, camera);
  });
}

const hote = document.querySelector('[data-axo3d]');
if (hote) axonometrie(hote);
