import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

let currentRenderer, currentScene, currentCamera, currentControls, animationId;

export function init3DViewer(container, modelPath) {
    // Очистка предыдущего
    if (currentRenderer) {
        currentRenderer.dispose();
        container.innerHTML = '';
        if (animationId) cancelAnimationFrame(animationId);
    }

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x1a1a1c);

    const camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 100);
    camera.position.set(2, 1.5, 3);

    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    container.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(0x888888));
    const dir = new THREE.DirectionalLight(0xffffff, 0.4);
    dir.position.set(1, 1, 1);
    scene.add(dir);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.target.set(0, 0.3, 0);
    controls.update();

    const loader = new GLTFLoader();
    loader.load(modelPath,
        (gltf) => {
            const model = gltf.scene;
            model.traverse((child) => {
                if (child.isMesh && child.material) {
                    child.material.roughness = Math.min(child.material.roughness || 0.5, 0.8);
                    child.material.metalness = Math.min(child.material.metalness || 0.1, 0.2);
                }
            });
            const box = new THREE.Box3().setFromObject(model);
            const center = box.getCenter(new THREE.Vector3());
            const size = box.getSize(new THREE.Vector3());
            const maxDim = Math.max(size.x, size.y, size.z);
            model.position.sub(center);
            const scale = 2 / maxDim;
            model.scale.setScalar(scale);
            scene.add(model);
            controls.target.set(0, 0, 0);
            controls.update();
        },
        undefined,
        (error) => console.error(error)
    );

    function animate() {
        animationId = requestAnimationFrame(animate);
        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    });

    // Сохраняем ссылки для возможной очистки
    currentRenderer = renderer;
    currentScene = scene;
    currentCamera = camera;
    currentControls = controls;
    currentAnimationId = animationId;
}