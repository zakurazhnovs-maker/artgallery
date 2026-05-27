import * as THREE from 'three';

const container = document.getElementById('canvas-container');
const scene = new THREE.Scene();
scene.background = new THREE.Color(0x1c1c1e);

const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 100);
camera.position.set(0, 0.5, 5);
camera.lookAt(0, 0, 0);

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
renderer.setSize(window.innerWidth, window.innerHeight);
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
container.appendChild(renderer.domElement);

const ambient = new THREE.AmbientLight(0x404040);
scene.add(ambient);
const light = new THREE.DirectionalLight(0xffffff, 0.5);
light.position.set(1, 1, 1);
scene.add(light);

const group = new THREE.Group();
const geometries = [
  new THREE.TorusKnotGeometry(0.4, 0.08, 128, 16),
  new THREE.SphereGeometry(0.5, 32, 16),
  new THREE.BoxGeometry(0.7, 0.7, 0.2)
];
const materials = [
  new THREE.MeshStandardMaterial({ color: 0x8e8e93, roughness: 0.4, metalness: 0.3 }),
  new THREE.MeshStandardMaterial({ color: 0x636366, roughness: 0.5, metalness: 0.2 }),
  new THREE.MeshStandardMaterial({ color: 0x48484a, roughness: 0.6, metalness: 0.1 })
];

const items = [];
geometries.forEach((geo, i) => {
  const mesh = new THREE.Mesh(geo, materials[i]);
  mesh.position.set(0, -1 + i * 1, 0);
  group.add(mesh);
  items.push(mesh);
});
scene.add(group);

function animate() {
  requestAnimationFrame(animate);
  items.forEach((item, i) => {
    item.rotation.x += 0.002 * (i + 1);
    item.rotation.y += 0.003 * (i + 1);
  });
  renderer.render(scene, camera);
}
animate();

window.addEventListener('resize', () => {
  camera.aspect = window.innerWidth / window.innerHeight;
  camera.updateProjectionMatrix();
  renderer.setSize(window.innerWidth, window.innerHeight);
});