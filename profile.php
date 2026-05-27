<?php require_once 'includes/auth.php'; requireLogin(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Личный кабинет</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .profile-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 2rem;
    max-width: 1000px;
    margin: 100px auto 40px;
    padding: 0 20px;
  }
  @media (max-width: 700px) { .profile-layout { grid-template-columns: 1fr; } }
  .profile-sidebar { display: flex; flex-direction: column; align-items: center; text-align: center; }
  .avatar-preview {
    width: 120px; height: 120px; border-radius: 50%; overflow: hidden;
    border: 2px solid var(--border); margin-bottom: 1rem;
  }
  .avatar-preview img { width: 100%; height: 100%; object-fit: cover; }
  .form-input, .form-textarea, .form-select {
    width: 100%; padding: 0.8rem 1rem; background: rgba(20,20,22,0.8);
    border: 1px solid var(--border); border-radius: 10px; color: var(--text);
    font-size: 0.95rem; font-family: inherit; outline: none; transition: border 0.2s, background 0.2s;
  }
  .form-input:focus, .form-textarea:focus, .form-select:focus {
    border-color: #8e8e93; background: rgba(30,30,32,0.9);
  }
  .form-textarea { resize: vertical; min-height: 90px; }
  .field-label { display: block; margin-bottom: 0.4rem; font-weight: 500; color: var(--text-secondary); font-size: 0.85rem; }
  .file-upload { position: relative; display: inline-block; overflow: hidden; margin-top: 0.3rem; }
  .file-upload input[type="file"] { position: absolute; left: 0; top: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer; }
  .file-label { display: inline-block; padding: 0.6rem 1.2rem; background: rgba(255,255,255,0.08); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-size: 0.9rem; cursor: pointer; transition: background 0.2s; }
  .file-upload:hover .file-label { background: rgba(255,255,255,0.12); }
  .section-title { font-weight: 500; margin-bottom: 1.2rem; color: var(--text); }
  .btn {
    cursor: pointer; display: inline-block; padding: 0.7rem 1.5rem;
    background: rgba(255,255,255,0.1); color: var(--text); font-weight: 500;
    border: none; border-radius: 10px; font-size: 0.95rem; text-align: center;
    text-decoration: none; transition: background 0.2s, transform 0.1s; outline: none;
  }
  .btn:hover { background: rgba(255,255,255,0.15); transform: scale(1.02); }
  .work-card {
    background: var(--surface); backdrop-filter: blur(16px); border: 1px solid var(--border);
    border-radius: 12px; padding: 1rem; display: flex; gap: 1rem; align-items: center;
    margin-bottom: 1rem;
  }
  .work-card img, .work-card .model-icon {
    width: 80px; height: 60px; object-fit: cover; border-radius: 6px;
  }
  .work-card .model-icon {
    display: flex; align-items: center; justify-content: center;
    background: rgba(255,255,255,0.05); color: var(--text-secondary); font-size: 1.2rem;
  }
  .work-card .work-info { flex: 1; }
  .work-card .work-info h4 { font-weight: 500; margin-bottom: 0.2rem; }
  .work-card .work-info p { font-size: 0.85rem; color: var(--text-secondary); }
  .work-card .actions { display: flex; gap: 0.5rem; }

  /* Модальное окно детального просмотра */
  #work-detail-modal {
    display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9); z-index: 200; justify-content: center;
    align-items: center; flex-direction: column;
  }
  #work-detail-modal img { max-width: 80%; max-height: 60vh; border-radius: 12px; margin-bottom: 20px; }
  #work-detail-modal h2 { color: white; margin: 10px 0; }
  #work-detail-modal p { color: #aaa; margin: 5px 0; max-width: 600px; }
  #work-detail-desc {
    max-height: 100px; overflow-y: auto; word-break: break-word;
  }
  /* Лайки и просмотры теперь вертикально, с отступами */
  #work-detail-stats {
    position: fixed; bottom: 20px; right: 30px;
    display: flex; flex-direction: column; gap: 0.5rem; z-index: 210;
    color: white; align-items: flex-end;
  }
  #work-detail-likes button {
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

<div class="profile-layout">
  <div class="profile-sidebar">
    <div class="avatar-preview">
      <img src="assets/uploads/avatars/default.png" alt="avatar" id="avatar-img">
    </div>
    <h2 id="display-name" style="font-weight:500; margin-bottom:0.3rem;"></h2>
    <p style="color:var(--text-secondary); font-size:0.9rem;" id="display-email"></p>
    <form id="avatar-form" enctype="multipart/form-data" style="margin-top:1.5rem;">
      <div class="file-upload">
        <span class="file-label">Выбрать фото</span>
        <input type="file" name="avatar" accept="image/*">
      </div>
      <button type="submit" class="btn" style="width:100%; margin-top:0.8rem;">Обновить аватар</button>
    </form>
  </div>

  <div>
    <div class="card">
      <div class="section-title">О себе</div>
      <form id="bio-form">
        <div class="form-group">
          <label class="field-label">Краткая информация</label>
          <textarea name="bio" class="form-textarea" placeholder="Расскажите о себе..." maxlength="300"></textarea>
        </div>
        <button type="submit" class="btn">Сохранить</button>
      </form>
    </div>

    <div class="card">
      <div class="section-title">Предложить работу</div>
      <form id="upload-work-form" enctype="multipart/form-data">
        <div class="form-group">
          <label class="field-label">Название</label>
          <input type="text" name="title" class="form-input" placeholder="Название" required maxlength="100">
        </div>
        <div class="form-group">
          <label class="field-label">Описание</label>
          <textarea name="description" class="form-textarea" placeholder="Описание" maxlength="250"></textarea>
        </div>
        <div class="form-group">
          <label class="field-label">Тип работы</label>
          <select name="type" id="work-type" class="form-select">
            <option value="painting">Картина (JPG/PNG)</option>
            <option value="3d_model">3D-модель (.glb/.gltf)</option>
          </select>
        </div>
        <div class="form-group" id="texture-upload">
          <label class="field-label">Изображение</label>
          <div class="file-upload">
            <span class="file-label">Выбрать файл</span>
            <input type="file" name="texture" accept=".jpg,.jpeg,.png">
          </div>
        </div>
        <div class="form-group hidden" id="model-upload">
          <label class="field-label">3D-модель</label>
          <div class="file-upload">
            <span class="file-label">Выбрать файл</span>
            <input type="file" name="model" accept=".glb,.gltf">
          </div>
        </div>
        <button type="submit" class="btn">Отправить на модерацию</button>
      </form>
    </div>

    <!-- Мои работы -->
    <div class="card">
      <div class="section-title">Мои работы</div>
      <div id="my-works">
        <p style="color:var(--text-secondary);">Загрузка...</p>
      </div>
    </div>
  </div>
</div>

<!-- Модальное окно детального просмотра -->
<div id="work-detail-modal">
  <button class="close-modal" onclick="closeWorkDetail()">✕</button>
  <img id="work-detail-img" src="" alt="" style="display:none;">
  <div id="work-detail-3d" style="width:80vw; height:80vh; display:none;"></div>
  <h2 id="work-detail-title"></h2>
  <p id="work-detail-author"></p>
  <p id="work-detail-desc"></p>
  <div id="work-detail-stats">
    <div id="work-detail-views"></div>
    <div id="work-detail-likes"></div>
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
let currentUser = null;

(async function init() {
  try {
    const res = await fetch('api/get_profile.php');
    const data = await res.json();
    console.log('Ответ get_profile:', data);
    if (!data.success) {
      alert('Ошибка загрузки профиля');
      return;
    }
    currentUser = data.user;
    console.log('Пользователь загружен:', currentUser);

    document.getElementById('avatar-img').src = currentUser.avatar_path || 'assets/uploads/avatars/default.png';
    document.getElementById('display-name').textContent = currentUser.username;
    document.getElementById('display-email').textContent = currentUser.email;
    document.querySelector('textarea[name="bio"]').value = currentUser.bio || '';

    loadMyWorks();
  } catch (e) {
    console.error('Ошибка инициализации профиля:', e);
  }
})();

document.getElementById('work-type').addEventListener('change', function() {
  const is3D = this.value === '3d_model';
  document.getElementById('texture-upload').classList.toggle('hidden', is3D);
  document.getElementById('model-upload').classList.toggle('hidden', !is3D);
});

document.getElementById('upload-work-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const res = await apiPost('api/upload_work.php', formData);
  alert(res.message);
  if (res.success) {
    e.target.reset();
    loadMyWorks();
  }
});

document.getElementById('bio-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const bio = new FormData(e.target).get('bio');
  await apiPost('api/update_profile.php', { bio });
  alert('Сохранено');
});

document.getElementById('avatar-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const res = await apiPost('api/upload_avatar.php', formData);
  if (res.success) window.location.reload();
  else alert(res.message);
});

async function loadMyWorks() {
  const container = document.getElementById('my-works');
  if (!currentUser || !currentUser.id) {
    console.error('currentUser не содержит id:', currentUser);
    container.innerHTML = '<p style="color:red;">Ошибка: не удалось определить пользователя. Перезайдите.</p>';
    return;
  }

  try {
    const worksRes = await fetch(`api/get_user_works.php?user_id=${currentUser.id}`);
    const worksData = await worksRes.json();
    console.log('Ответ get_user_works:', worksData);

    if (!worksData.success) {
      container.innerHTML = `<p style="color:red;">Ошибка загрузки работ: ${worksData.message || ''}</p>`;
      return;
    }

    if (!worksData.works.length) {
      container.innerHTML = '<p style="color:var(--text-secondary);">У вас пока нет работ.</p>';
      return;
    }

    container.innerHTML = worksData.works.map(w => {
      const is3D = w.type === '3d_model';
      const previewHtml = is3D
        ? `<div class="model-icon">3D</div>`
        : (w.texture_path ? `<img src="${w.texture_path}" alt="">` : '<div>—</div>');
      return `
        <div class="work-card">
          ${previewHtml}
          <div class="work-info">
            <h4>${w.title}</h4>
            <p>${w.status === 'approved' ? 'Опубликована' : (w.status === 'rejected' ? 'Отклонена' : 'На модерации')}</p>
          </div>
          <div class="actions">
            <button class="btn" onclick="viewWorkDetail(${w.id})">Смотреть</button>
            <button class="btn" onclick="deleteWork(${w.id})">Удалить</button>
          </div>
        </div>
      `;
    }).join('');
  } catch (e) {
    console.error('Ошибка загрузки работ:', e);
    container.innerHTML = '<p style="color:red;">Ошибка сети.</p>';
  }
}

window.deleteWork = async function(workId) {
  if (!confirm('Удалить работу навсегда?')) return;
  const res = await apiPost('api/delete_work.php', { work_id: workId });
  if (res.success) {
    loadMyWorks();
  } else {
    alert('Ошибка: ' + (res.message || 'неизвестно'));
  }
};

window.viewWorkDetail = async function(workId) {
  if (!currentUser) return;

  const modal = document.getElementById('work-detail-modal');
  const img = document.getElementById('work-detail-img');
  const container3D = document.getElementById('work-detail-3d');
  const titleEl = document.getElementById('work-detail-title');
  const authorEl = document.getElementById('work-detail-author');
  const descEl = document.getElementById('work-detail-desc');
  const likesContainer = document.getElementById('work-detail-likes');
  const viewsContainer = document.getElementById('work-detail-views');

  let work = null;
  try {
    const res = await fetch(`api/get_user_works.php?user_id=${currentUser.id}`);
    const data = await res.json();
    work = data.works.find(w => w.id == workId);
  } catch (e) {
    console.error(e);
    return;
  }
  if (!work) {
    alert('Работа не найдена');
    return;
  }

  modal.style.display = 'flex';
  img.style.display = 'none';
  container3D.style.display = 'none';

  titleEl.textContent = work.title;
  authorEl.textContent = `Автор: ${currentUser.username}`;
  descEl.textContent = work.description || 'Без описания';

  viewsContainer.textContent = '';
  likesContainer.innerHTML = '';

  // Отправляем просмотр
  fetch('api/view.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ artwork_id: work.id })
  }).catch(() => {});

  // Получаем просмотры
  fetch(`api/get_views.php?artwork_id=${work.id}`)
    .then(r => r.json())
    .then(data => {
      if (data.success) viewsContainer.textContent = `👁️ ${data.views}`;
    });

  // Получаем лайки
  fetch(`api/get_likes.php?artwork_id=${work.id}`)
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const heart = data.isLiked ? '❤️' : '🤍';
        likesContainer.innerHTML = `
          <button id="like-btn" style="background:none; border:none; font-size:1.5rem; cursor:pointer; color:white;">
            ${heart} <span id="likes-count">${data.likes}</span>
          </button>
        `;
        document.getElementById('like-btn').addEventListener('click', async () => {
          const likeRes = await apiPost('api/like.php', { artwork_id: work.id });
          if (likeRes.success) {
            const newCount = likeRes.liked ? data.likes + 1 : data.likes - 1;
            document.getElementById('likes-count').textContent = newCount;
            document.getElementById('like-btn').innerHTML = `${likeRes.liked ? '❤️' : '🤍'} ${newCount}`;
          }
        });
      }
    });

  // Показываем контент в зависимости от типа
  if (work.type === 'painting') {
    img.src = work.texture_path;
    img.style.display = 'block';
  } else if (work.type === '3d_model') {
    container3D.style.display = 'block';
    container3D.innerHTML = '';
    init3DViewerInModal(container3D, work.model_path);
  }
};

window.closeWorkDetail = function() {
  document.getElementById('work-detail-modal').style.display = 'none';
  const container3D = document.getElementById('work-detail-3d');
  if (container3D) container3D.innerHTML = '';
};

// Встроенный 3D-просмотрщик
async function init3DViewerInModal(container, modelPath) {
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
      (error) => console.error(error)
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