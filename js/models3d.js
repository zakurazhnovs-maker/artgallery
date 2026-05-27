(async function() {
    const grid = document.getElementById('models-grid');
    if (!grid) return;

    try {
        const res = await fetch('api/get_approved_works.php?type=3d_model');
        const text = await res.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error('Сервер вернул не JSON: ' + text.substring(0, 100));
        }

        if (!data.success || !data.works.length) {
            grid.innerHTML = '<p style="color:var(--text-secondary); text-align:center;">Нет одобренных 3D-моделей.</p>';
            return;
        }

        const THREE = await import('three');
        const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');

        grid.innerHTML = '';
        const previewRenderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        previewRenderer.setSize(250, 180);
        previewRenderer.setClearColor(0x000000, 0);

        for (const work of data.works) {
            const card = document.createElement('div');
            card.className = 'model-card';
            const previewDiv = document.createElement('div');
            previewDiv.className = 'preview';
            previewDiv.style.position = 'relative';
            previewDiv.innerHTML = '<span style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); color:var(--text-secondary);">Загрузка…</span>';
            const infoDiv = document.createElement('div');
            infoDiv.className = 'info';
            infoDiv.innerHTML = `<h3>${work.title}</h3><p>${work.username}</p>`;
            card.appendChild(previewDiv);
            card.appendChild(infoDiv);
            card.addEventListener('click', () => openViewer(work));
            grid.appendChild(card);

            renderPreview(work, previewDiv, THREE, GLTFLoader, previewRenderer);
        }
    } catch (e) {
        console.error('Ошибка:', e);
        grid.innerHTML = `<p style="color:red; text-align:center;">Ошибка: ${e.message}</p>`;
    }
})();

async function renderPreview(work, container, THREE, GLTFLoader, renderer) {
    try {
        const loader = new GLTFLoader();
        const gltf = await loader.loadAsync(work.model_path);
        const model = gltf.scene;
        const scene = new THREE.Scene();
        scene.background = null;
        scene.add(model);

        const box = new THREE.Box3().setFromObject(model);
        const center = box.getCenter(new THREE.Vector3());
        const size = box.getSize(new THREE.Vector3());
        const maxDim = Math.max(size.x, size.y, size.z);
        model.position.sub(center);
        const scale = 1.2 / maxDim;
        model.scale.setScalar(scale);

        scene.add(new THREE.AmbientLight(0xcccccc));
        const dir1 = new THREE.DirectionalLight(0xffffff, 0.6);
        dir1.position.set(1, 1, 1);
        scene.add(dir1);
        const dir2 = new THREE.DirectionalLight(0xffffff, 0.4);
        dir2.position.set(-1, 0.5, -0.5);
        scene.add(dir2);

        const camera = new THREE.PerspectiveCamera(45, 250 / 180, 0.1, 100);
        camera.position.set(0.8, 0.6, 1.2);
        camera.lookAt(0, 0, 0);

        renderer.render(scene, camera);
        const canvas = renderer.domElement.cloneNode();
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        container.innerHTML = '';
        container.appendChild(canvas);
        scene.clear();
    } catch (e) {
        console.error('Превью не загрузилось:', work.title, e);
        container.innerHTML = '<span style="color:var(--text-secondary);">3D</span>';
    }
}

async function openViewer(work) {
    const modal = document.getElementById('viewer-modal');
    const container = document.getElementById('viewer-container');
    const likesPanel = document.getElementById('viewer-likes');
    const viewsPanel = document.getElementById('viewer-views');

    modal.style.display = 'block';
    container.innerHTML = '';

    // Просмотр
    fetch('api/view.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ artwork_id: work.id })
    }).catch(console.error);

    // Лайки и просмотры (без изменений)
    if (viewsPanel) {
        viewsPanel.textContent = '';
        fetch(`api/get_views.php?artwork_id=${work.id}`)
            .then(r => r.json())
            .then(data => { if (data.success) viewsPanel.textContent = `👁️ ${data.views}`; });
    }
    if (likesPanel) {
        likesPanel.innerHTML = '';
        fetch(`api/get_likes.php?artwork_id=${work.id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const heart = data.isLiked ? '❤️' : '🤍';
                    likesPanel.innerHTML = `
                        <button id="like-btn-3d" style="background:none; border:none; font-size:1.5rem; cursor:pointer; color:white;">
                            ${heart} <span id="likes-count-3d">${data.likes}</span>
                        </button>
                    `;
                    document.getElementById('like-btn-3d').addEventListener('click', async () => {
                        const likeRes = await fetch('api/like.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ artwork_id: work.id })
                        });
                        const likeData = await likeRes.json();
                        if (likeData.success) {
                            const newCount = likeData.liked ? data.likes + 1 : data.likes - 1;
                            document.getElementById('likes-count-3d').textContent = newCount;
                            document.getElementById('like-btn-3d').innerHTML = likeData.liked ? '❤️ ' + newCount : '🤍 ' + newCount;
                        }
                    });
                }
            });
    }

    // Импорт модулей и создание сцены
    const [THREE, { OrbitControls }, { GLTFLoader }] = await Promise.all([
        import('three'),
        import('three/addons/controls/OrbitControls.js'),
        import('three/addons/loaders/GLTFLoader.js')
    ]);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x1a1a1c);

    const camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 100);
    camera.position.set(2, 1.5, 3);
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(container.clientWidth, container.clientHeight);
    renderer.shadowMap.enabled = true;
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
    loader.load(work.model_path,
        (gltf) => {
            const model = gltf.scene;
            // Матовые материалы
            model.traverse((child) => {
                if (child.isMesh && child.material) {
                    child.material.roughness = Math.min(child.material.roughness || 0.5, 0.8);
                    child.material.metalness = Math.min(child.material.metalness || 0.1, 0.2);
                }
            });

            // Улучшенное центрирование
            const box = new THREE.Box3().setFromObject(model);
            const size = box.getSize(new THREE.Vector3());
            const center = box.getCenter(new THREE.Vector3());

            // Перемещаем модель так, чтобы её центр совпал с началом координат
            model.position.x -= center.x;
            model.position.y -= center.y;
            model.position.z -= center.z;

            // Масштабируем до целевого размера (2 единицы по наибольшей оси)
            const maxDim = Math.max(size.x, size.y, size.z);
            const targetSize = 2;
            const scale = targetSize / maxDim;
            model.scale.set(scale, scale, scale);

            scene.add(model);
            controls.target.set(0, 0, 0);
            controls.update();
        },
        undefined,
        (error) => {
            console.error(error);
            container.innerHTML = '<p style="color:white; text-align:center; padding-top:50px;">Не удалось загрузить модель</p>';
        }
    );

    function animate() {
        requestAnimationFrame(animate);
        controls.update();
        renderer.render(scene, camera);
    }
    animate();

    window.addEventListener('resize', () => {
        camera.aspect = container.clientWidth / container.clientHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(container.clientWidth, container.clientHeight);
    });

    window.closeViewer = function() {
        modal.style.display = 'none';
        renderer.dispose();
        container.innerHTML = '';
        window.removeEventListener('resize', null);
    };
}

const closeBtn = document.getElementById('close-viewer-btn');
if (closeBtn) {
    closeBtn.addEventListener('click', () => {
        if (window.closeViewer) window.closeViewer();
    });
}