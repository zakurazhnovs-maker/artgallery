import * as THREE from 'three';
import { PointerLockControls } from 'three/addons/controls/PointerLockControls.js';

export async function initGallery(container, options = {}) {
    const { backgroundMode = false } = options;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x1a1a1c);
    scene.fog = new THREE.Fog(0x1a1a1c, 5, 25);

    const camera = new THREE.PerspectiveCamera(65, window.innerWidth / window.innerHeight, 0.1, 100);
    camera.position.set(0, 1.6, 5);

    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    container.appendChild(renderer.domElement);

    const ambient = new THREE.AmbientLight(0x404040);
    scene.add(ambient);
    const dirLight = new THREE.DirectionalLight(0xffffff, 0.8);
    dirLight.position.set(5, 10, 5);
    dirLight.castShadow = true;
    dirLight.shadow.mapSize.width = 1024;
    dirLight.shadow.mapSize.height = 1024;
    scene.add(dirLight);

    // Комната
    const room = new THREE.Group();
    const wallMat = new THREE.MeshStandardMaterial({ color: 0x2a2a2a, roughness: 0.9 });
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(12, 12), new THREE.MeshStandardMaterial({ color: 0x1a1a1a, roughness: 0.8 }));
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    room.add(floor);

    const wallPositions = [
        [0, 1.5, -6, 0], [0, 1.5, 6, Math.PI],
        [-6, 1.5, 0, Math.PI / 2], [6, 1.5, 0, -Math.PI / 2]
    ];
    wallPositions.forEach(([x, y, z, ry]) => {
        const wall = new THREE.Mesh(new THREE.PlaneGeometry(12, 3), wallMat);
        wall.position.set(x, y, z);
        wall.rotation.y = ry;
        wall.receiveShadow = true;
        room.add(wall);
    });

    const ceiling = new THREE.Mesh(new THREE.PlaneGeometry(12, 12), new THREE.MeshStandardMaterial({ color: 0x1c1c1e, roughness: 0.9 }));
    ceiling.position.y = 3;
    ceiling.rotation.x = Math.PI / 2;
    room.add(ceiling);
    scene.add(room);

    // Частицы
    const particlesGeometry = new THREE.BufferGeometry();
    const particlesCount = 300;
    const posArray = new Float32Array(particlesCount * 3);
    for (let i = 0; i < particlesCount * 3; i += 3) {
        posArray[i] = (Math.random() - 0.5) * 12;
        posArray[i + 1] = Math.random() * 3;
        posArray[i + 2] = (Math.random() - 0.5) * 12;
    }
    particlesGeometry.setAttribute('position', new THREE.BufferAttribute(posArray, 3));
    const particlesMat = new THREE.PointsMaterial({ color: 0xffffff, size: 0.02, blending: THREE.AdditiveBlending, transparent: true, opacity: 0.3 });
    const particles = new THREE.Points(particlesGeometry, particlesMat);
    scene.add(particles);

    // Загружаем картины с сохранением пропорций и размещением на трёх стенах
    const interactiveObjects = [];
    try {
        const res = await fetch('api/get_approved_works.php?type=painting');
        const data = await res.json();
        if (data.success && data.works.length) {
            const textureLoader = new THREE.TextureLoader();
            const paintings = data.works;

            const loadedTextures = await Promise.all(
                paintings.map(w => {
                    return new Promise((resolve, reject) => {
                        textureLoader.load(
                            w.texture_path,
                            texture => resolve({ ...w, texture }),
                            undefined,
                            reject
                        );
                    });
                })
            );

            // Параметры стен (смещение от стены, чтобы избежать z-fighting)
            const wallOffset = 0.1; // расстояние, на которое картина отодвигается от стены внутрь комнаты
            const walls = [
                { pos: new THREE.Vector3(0, 0, -6), normal: new THREE.Vector3(0, 0, 1),  rotY: 0,            width: 10, height: 2.8, gap: 0.3, axis: 'x' },
                { pos: new THREE.Vector3(-6, 0, 0), normal: new THREE.Vector3(1, 0, 0),  rotY: Math.PI / 2,  width: 10, height: 2.8, gap: 0.3, axis: 'z' },
                { pos: new THREE.Vector3(6, 0, 0),  normal: new THREE.Vector3(-1, 0, 0), rotY: -Math.PI / 2, width: 10, height: 2.8, gap: 0.3, axis: 'z' }
            ];

            const perWall = Math.ceil(loadedTextures.length / walls.length);
            const wallGroups = walls.map((wall, i) => ({
                wall,
                works: loadedTextures.slice(i * perWall, (i + 1) * perWall)
            }));

            for (const group of wallGroups) {
                const { wall, works } = group;
                if (!works.length) continue;

                const maxAreaPerPainting = wall.width / works.length;
                let startOffset = -wall.width / 2 + maxAreaPerPainting / 2;

                for (const w of works) {
                    const texture = w.texture;
                    const imgWidth = texture.image ? texture.image.width : 500;
                    const imgHeight = texture.image ? texture.image.height : 500;
                    const aspect = imgWidth / imgHeight;

                    const maxWidth = maxAreaPerPainting - wall.gap;
                    const maxHeight = wall.height - 0.4;

                    let planeWidth, planeHeight;
                    if (maxWidth / maxHeight > aspect) {
                        planeHeight = maxHeight;
                        planeWidth = planeHeight * aspect;
                    } else {
                        planeWidth = maxWidth;
                        planeHeight = planeWidth / aspect;
                    }

                    const painting = new THREE.Mesh(
                        new THREE.PlaneGeometry(planeWidth, planeHeight),
                        new THREE.MeshStandardMaterial({ map: texture, roughness: 0.3 })
                    );

                    // Позиция с учётом смещения от стены
                    const basePos = wall.pos.clone();
                    if (wall.axis === 'x') {
                        basePos.x += startOffset;
                        basePos.z += wall.normal.z * wallOffset; // для передней стены normal.z = 1 => +0.08 от стены
                    } else {
                        basePos.x += wall.normal.x * wallOffset; // для левой normal.x = 1 => -6 + 0.08, для правой normal.x = -1 => 6 - 0.08
                        basePos.z += startOffset;
                    }

                    painting.position.copy(basePos);
                    painting.position.y = 1.5;
                    painting.rotation.y = wall.rotY;
                    painting.receiveShadow = true;
                    painting.userData = {
                        id: w.id,
                        title: w.title,
                        author: w.username,
                        author_id: w.user_id,
                        description: w.description,
                        texture_path: w.texture_path
                    };
                    scene.add(painting);
                    interactiveObjects.push(painting);

                    startOffset += planeWidth / 2 + wall.gap + planeWidth / 2;
                }
            }
        }
    } catch (e) {
        console.error('Ошибка загрузки картин:', e);
    }

    // Управление
    const controls = new PointerLockControls(camera, document.body);
    const canvas = renderer.domElement;
    canvas.addEventListener('click', () => {
        const overlay = document.getElementById('auth-overlay');
        if (!overlay || overlay.classList.contains('hidden')) {
            controls.lock();
        }
    });
    controls.addEventListener('lock', () => {
        const hint = document.querySelector('.hint');
        if (hint) hint.style.display = 'none';
    });
    controls.addEventListener('unlock', () => {
        const hint = document.querySelector('.hint');
        if (hint) hint.style.display = 'block';
    });

    const keys = { w: false, a: false, s: false, d: false };
    window.addEventListener('keydown', (e) => {
        switch (e.code) {
            case 'KeyW': keys.w = true; break;
            case 'KeyA': keys.a = true; break;
            case 'KeyS': keys.s = true; break;
            case 'KeyD': keys.d = true; break;
            case 'KeyE':
                if (controls.isLocked) {
                    const modal = document.getElementById('detail-modal');
                    if (modal && modal.style.display === 'flex') {
                        modal.style.display = 'none';
                        controls.lock();
                    } else if (intersectedObject) {
                        openDetailView(intersectedObject.userData);
                        controls.unlock();
                    }
                }
                break;
        }
    });
    window.addEventListener('keyup', (e) => {
        switch (e.code) {
            case 'KeyW': keys.w = false; break;
            case 'KeyA': keys.a = false; break;
            case 'KeyS': keys.s = false; break;
            case 'KeyD': keys.d = false; break;
        }
    });

    const raycaster = new THREE.Raycaster();
    let intersectedObject = null;

    const hud = document.createElement('div');
    hud.style.cssText = `
        position: fixed; bottom: 60px; left: 50%; transform: translateX(-50%);
        padding: 8px 18px; background: rgba(20,20,20,0.8); backdrop-filter: blur(10px);
        border-radius: 20px; color: #eee; font-size: 0.9rem;
        font-family: 'Inter', sans-serif; display: none; z-index: 50;
        border: 1px solid rgba(255,255,255,0.1);
    `;
    document.body.appendChild(hud);

    const speed = 5;
    const clock = new THREE.Clock();

    function animate() {
        requestAnimationFrame(animate);
        const delta = Math.min(clock.getDelta(), 0.1);

        if (controls.isLocked) {
            const moveDir = new THREE.Vector3();
            if (keys.w) moveDir.z -= 1;
            if (keys.s) moveDir.z += 1;
            if (keys.a) moveDir.x -= 1;
            if (keys.d) moveDir.x += 1;
            if (moveDir.length() > 0) {
                moveDir.normalize().multiplyScalar(speed * delta);
                controls.moveRight(moveDir.x);
                controls.moveForward(-moveDir.z);
            }
            camera.position.x = Math.max(-5.5, Math.min(5.5, camera.position.x));
            camera.position.z = Math.max(-5.5, Math.min(5.5, camera.position.z));
            camera.position.y = 1.6;

            raycaster.setFromCamera(new THREE.Vector2(0, 0), camera);
            const intersects = raycaster.intersectObjects(interactiveObjects);
            if (intersects.length > 0) {
                const obj = intersects[0].object;
                if (obj.userData && obj.userData.title) {
                    intersectedObject = obj;
                    hud.textContent = `${obj.userData.title} — ${obj.userData.author} [E — посмотреть]`;
                    hud.style.display = 'block';
                } else {
                    intersectedObject = null;
                    hud.style.display = 'none';
                }
            } else {
                intersectedObject = null;
                hud.style.display = 'none';
            }
        } else {
            hud.style.display = 'none';
            intersectedObject = null;
        }

        particles.rotation.y += delta * 0.01;
        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    });
}

// Детальный просмотр картины (лайки/просмотры в правом нижнем углу, имя автора – ссылка)
async function openDetailView(work) {
    const modal = document.getElementById('detail-modal');
    const img = document.getElementById('detail-img');
    const title = document.getElementById('detail-title');
    const author = document.getElementById('detail-author');
    const desc = document.getElementById('detail-description');
    const likesContainer = document.getElementById('detail-likes');
    const viewsContainer = document.getElementById('detail-views');

    img.src = work.texture_path;
    img.style.display = 'block';
    title.textContent = work.title;
    author.innerHTML = `Автор: <a href="public_profile.php?id=${work.author_id}" style="color: var(--primary);">${work.author}</a>`;
    desc.textContent = work.description || 'Без описания';
    modal.style.display = 'flex';

    fetch('api/view.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ artwork_id: work.id })
    }).catch(console.error);

    if (viewsContainer) {
        viewsContainer.textContent = '';
        try {
            const vRes = await fetch(`api/get_views.php?artwork_id=${work.id}`);
            const vData = await vRes.json();
            if (vData.success) {
                viewsContainer.textContent = `👁️ ${vData.views}`;
            }
        } catch (e) {
            viewsContainer.textContent = '';
        }
    }

    if (likesContainer) {
        likesContainer.innerHTML = '';
        try {
            const res = await fetch(`api/get_likes.php?artwork_id=${work.id}`);
            const data = await res.json();
            if (data.success) {
                const heartIcon = data.isLiked ? '❤️' : '🤍';
                likesContainer.innerHTML = `
                    <button id="like-btn" style="background:none; border:none; font-size:1.5rem; cursor:pointer; padding:0.5rem; color:white;">
                        ${heartIcon} <span id="likes-count">${data.likes}</span>
                    </button>
                `;
                const likeBtn = document.getElementById('like-btn');
                likeBtn.addEventListener('click', async () => {
                    const likeRes = await fetch('api/like.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ artwork_id: work.id })
                    });
                    const likeData = await likeRes.json();
                    if (likeData.success) {
                        const newCount = likeData.liked ? data.likes + 1 : data.likes - 1;
                        document.getElementById('likes-count').textContent = newCount;
                        likeBtn.innerHTML = likeData.liked ? '❤️ ' + newCount : '🤍 ' + newCount;
                    }
                });
            }
        } catch (e) {
            console.error(e);
        }
    }
}