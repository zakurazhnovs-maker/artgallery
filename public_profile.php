<?php require_once 'includes/config.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Профиль художника</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .container { max-width:900px; margin:100px auto 40px; padding:0 20px; }
  #profile-info { margin-bottom: 2rem; }
  .profile-header { display: flex; align-items: center; gap: 1.5rem; }
  .avatar-preview {
    width: 120px; height: 120px; border-radius: 50%; overflow: hidden;
    border: 2px solid var(--border);
  }
  .avatar-preview img { width: 100%; height: 100%; object-fit: cover; }
  .works-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 1.5rem;
  }
  .work-card {
    background: var(--surface);
    backdrop-filter: blur(12px);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.2s;
  }
  .work-card:hover { transform: translateY(-4px); }
  .work-card img, .work-card .model-icon {
    width: 100%; height: 160px; object-fit: cover; display: block;
  }
  .work-card .model-icon {
    display: flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,0.05); color: var(--text-secondary);
    font-size: 2rem;
  }
  .work-card .card-info { padding: 0.8rem; }
  .work-card .card-info h3 { font-size: 1rem; margin-bottom: 0.2rem; }
  .work-card .card-info p { font-size: 0.85rem; color: var(--text-secondary); }

  /* Модальное окно */
  #detail-modal {
    display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9); z-index: 200; justify-content: center;
    align-items: center; flex-direction: column;
  }
  #detail-modal img { max-width: 80%; max-height: 60vh; border-radius: 12px; margin-bottom: 20px; }
  #detail-modal h2 { color: white; margin: 10px 0; }
  #detail-modal p { color: #aaa; margin: 5px 0; max-width: 600px; }
  #detail-description {
    max-height: 100px; overflow-y: auto; word-break: break-word;
  }
  #detail-stats {
    position: fixed; bottom: 20px; right: 30px;
    display: flex; flex-direction: column; gap: 0.5rem; z-index: 210;
    color: white; align-items: flex-end;
  }
  #detail-likes button {
    background: none; border: none; font-size: 1.5rem; cursor: pointer; color: white;
  }
  .close-modal {
    position: absolute; top: 30px; right: 30px; background: rgba(255,255,255,0.1);
    border: none; color: white; font-size: 24px; width: 40px; height: 40px;
    border-radius: 50%; cursor: pointer;
  }
</style>
</head>
<body>
<nav></nav>

<div class="container">
  <div id="profile-info" class="card"></div>
  <h2 style="margin-bottom:1.5rem;">Работы</h2>
  <div id="user-works" class="works-grid"></div>
</div>

<!-- Модальное окно -->
<div id="detail-modal">
  <button class="close-modal" onclick="closeDetail()">✕</button>
  <img id="detail-img" src="" alt="" style="display:none;">
  <div id="detail-3d" style="width:80vw; height:80vh; display:none;"></div>
  <h2 id="detail-title"></h2>
  <p id="detail-author"></p>
  <p id="detail-description"></p>
  <div id="detail-stats">
    <div id="detail-views"></div>
    <div id="detail-likes"></div>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script type="importmap">
{
  "imports": {
    "three": "/assets/three/build/three.module.js",
    "three/addons/": "/assets/three/examples/jsm/"
  }
}
</script>
<script>
const params = new URLSearchParams(window.location.search);
const userId = params.get('id');
if (!userId) {
    document.body.innerHTML = '<p style="color:white; text-align:center; margin-top:100px;">Пользователь не указан.</p>';
} else {
    loadProfile(userId);
}

let currentUser = null; // данные авторизованного пользователя (если есть)
let profileWorks = [];   // список работ для быстрого доступа

// Проверяем авторизацию текущего пользователя
(async function checkAuth() {
    try {
        const res = await fetch('api/get_profile.php');
        const data = await res.json();
        if (data.success) currentUser = data.user;
    } catch (e) {}
})();

async function loadProfile(userId) {
    try {
        const res = await fetch(`api/get_profile.php?user_id=${userId}`);
        const data = await res.json();
        if (!data.success) {
            document.getElementById('profile-info').innerHTML = '<p>Пользователь не найден.</p>';
            return;
        }
        const user = data.user;
        document.getElementById('profile-info').innerHTML = `
            <div class="profile-header">
                <div class="avatar-preview"><img src="${user.avatar_path || 'assets/uploads/avatars/default.png'}" alt="avatar"></div>
                <div>
                    <h2>${user.username}</h2>
                    <p>${user.bio || ''}</p>
                </div>
            </div>
        `;

        const worksRes = await fetch(`api/get_user_works.php?user_id=${userId}&status=approved`);
        const worksData = await worksRes.json();
        const container = document.getElementById('user-works');
        if (!worksData.success || !worksData.works.length) {
            container.innerHTML = '<p style="color:var(--text-secondary);">Нет опубликованных работ.</p>';
            return;
        }
        profileWorks = worksData.works;
        container.innerHTML = profileWorks.map(w => {
            const is3D = w.type === '3d_model';
            const preview = is3D
                ? `<div class="model-icon">3D</div>`
                : (w.texture_path ? `<img src="${w.texture_path}" alt="">` : '<div class="model-icon">—</div>');
            return `
                <div class="work-card" onclick="viewDetail(${w.id})">
                    ${preview}
                    <div class="card-info">
                        <h3>${w.title}</h3>
                        <p>${w.type === '3d_model' ? '3D-модель' : 'Картина'}</p>
                    </div>
                </div>
            `;
        }).join('');
    } catch (e) {
        console.error(e);
    }
}

// Открыть детальный просмотр
window.viewDetail = async function(workId) {
    const work = profileWorks.find(w => w.id == workId);
    if (!work) return;

    const modal = document.getElementById('detail-modal');
    const img = document.getElementById('detail-img');
    const container3D = document.getElementById('detail-3d');
    const titleEl = document.getElementById('detail-title');
    const authorEl = document.getElementById('detail-author');
    const descEl = document.getElementById('detail-description');
    const likesCont = document.getElementById('detail-likes');
    const viewsCont = document.getElementById('detail-views');

    modal.style.display = 'flex';
    img.style.display = 'none';
    container3D.style.display = 'none';

    titleEl.textContent = work.title;
    authorEl.textContent = `Автор: ${work.username || 'Неизвестен'}`;
    descEl.textContent = work.description || 'Без описания';

    // Просмотры и лайки
    viewsCont.textContent = '';
    likesCont.innerHTML = '';

    // Отправляем просмотр (только если авторизован, но можно и без — решите сами, у нас view.php требует авторизации)
    if (currentUser) {
        fetch('api/view.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ artwork_id: work.id })
        }).catch(() => {});
    }

    fetch(`api/get_views.php?artwork_id=${work.id}`)
        .then(r => r.json())
        .then(data => { if (data.success) viewsCont.textContent = `👁️ ${data.views}`; });

    fetch(`api/get_likes.php?artwork_id=${work.id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const heart = data.isLiked ? '❤️' : '🤍';
                likesCont.innerHTML = `
                    <button id="detail-like-btn" style="background:none; border:none; font-size:1.5rem; cursor:pointer; color:white;">
                        ${heart} <span id="likes-count">${data.likes}</span>
                    </button>
                `;
                const likeBtn = document.getElementById('detail-like-btn');
                if (likeBtn) {
                    likeBtn.addEventListener('click', async () => {
                        if (!currentUser) {
                            alert('Войдите, чтобы поставить лайк');
                            return;
                        }
                        const likeRes = await fetch('api/like.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ artwork_id: work.id })
                        });
                        const likeData = await likeRes.json();
                        if (likeData.success) {
                            const newCount = likeData.liked ? data.likes + 1 : data.likes - 1;
                            document.getElementById('likes-count').textContent = newCount;
                            likeBtn.innerHTML = `${likeData.liked ? '❤️' : '🤍'} ${newCount}`;
                        }
                    });
                }
            }
        });

    // Контент
    if (work.type === 'painting' && work.texture_path) {
        img.src = work.texture_path;
        img.style.display = 'block';
    } else if (work.type === '3d_model' && work.model_path) {
        container3D.style.display = 'block';
        container3D.innerHTML = '';
        init3DViewerInDetail(container3D, work.model_path);
    }
};

window.closeDetail = function() {
    document.getElementById('detail-modal').style.display = 'none';
    const c3d = document.getElementById('detail-3d');
    if (c3d) c3d.innerHTML = '';
};

// Встроенный 3D-просмотрщик (идентичен тому, что в profile.php)
async function init3DViewerInDetail(container, modelPath) {
  try {
    const THREE = await import('three');
    const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');
    const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');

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
        const size = box.getSize(new THREE.Vector3());
        const center = box.getCenter(new THREE.Vector3());

        model.position.x -= center.x;
        model.position.y -= center.y;
        model.position.z -= center.z;

        const maxDim = Math.max(size.x, size.y, size.z);
        const scale = 2 / maxDim;
        model.scale.set(scale, scale, scale);

        scene.add(model);
        controls.target.set(0, 0, 0);
        controls.update();
      },
      undefined,
      (err) => console.error(err)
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
  } catch (e) {
    console.error(e);
    container.innerHTML = '<p style="color:white; text-align:center; padding-top:50px;">Не удалось загрузить 3D-просмотрщик.</p>';
  }
}
</script>
</body>
</html>