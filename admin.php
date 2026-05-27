<?php require_once 'includes/auth.php'; requireAdmin(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Панель администратора</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
  .tabs button { padding: 10px 20px; border: none; background: rgba(255,255,255,0.05); color: var(--text); border-radius: 12px; cursor: pointer; font-size: 1rem; }
  .tabs button.active { background: rgba(255,255,255,0.15); }
  .tab-content { display: none; }
  .tab-content.active { display: block; }
  .preview-thumb { width: 60px; height: 45px; object-fit: cover; border-radius: 6px; cursor: pointer; background: var(--border); }
  .preview-model { display: inline-block; padding: 4px 12px; background: rgba(255,255,255,0.05); border-radius: 8px; cursor: pointer; color: var(--text-secondary); }
  .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 200; }
  .modal-content { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); max-width: 90vw; max-height: 90vh; }
  .modal-content img { max-width: 100%; max-height: 80vh; border-radius: 12px; }
  .close-modal { position: absolute; top: 20px; right: 30px; color: white; font-size: 32px; cursor: pointer; }
</style>
<script type="importmap">
{
  "imports": {
    "three": "/assets/three/build/three.module.js",
    "three/addons/": "/assets/three/examples/jsm/"
  }
}
</script>
</head>
<body>
<nav></nav>

<div style="max-width:1300px; margin:100px auto 40px; padding:0 20px;">
  <div class="tabs">
    <button id="tab-works" class="active">Работы</button>
    <button id="tab-users">Пользователи</button>
  </div>

  <!-- Вкладка Работ -->
  <div id="content-works" class="tab-content active">
    <div class="table-wrapper">
      <table id="works-table">
        <thead>
          <tr><th>ID</th><th>Автор</th><th>Название</th><th>Тип</th><th>Статус</th><th>Просмотр</th><th>Действия</th></tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>

  <!-- Вкладка Пользователи -->
  <div id="content-users" class="tab-content">
    <div class="table-wrapper">
      <table id="users-table">
        <thead>
          <tr><th>ID</th><th>Логин</th><th>Email</th><th>Роль</th><th>Статус</th><th>Действия</th></tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Модальное окно для предпросмотра картин -->
<div id="preview-modal" class="modal">
  <span class="close-modal" onclick="closePreview()">✕</span>
  <div class="modal-content">
    <img id="preview-img" src="" alt="">
    <div id="preview-3d-container" style="width:80vw;height:80vh;display:none;"></div>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script>
let currentTab = 'works';

document.getElementById('tab-works').addEventListener('click', () => switchTab('works'));
document.getElementById('tab-users').addEventListener('click', () => switchTab('users'));

function switchTab(tab) {
  currentTab = tab;
  document.querySelectorAll('.tabs button').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-' + tab).classList.add('active');
  document.getElementById('content-' + tab).classList.add('active');
  if (tab === 'works') loadWorks();
  if (tab === 'users') loadUsers();
}

// ========== РАБОТЫ ==========
async function loadWorks() {
  const res = await fetch('api/get_all_works.php');
  const data = await res.json();
  const tbody = document.querySelector('#works-table tbody');
  tbody.innerHTML = '';
  data.works.forEach(w => {
    const tr = document.createElement('tr');
    let previewHtml = '';
    if (w.type === 'painting' && w.texture_path) {
      previewHtml = `<img src="${w.texture_path}" class="preview-thumb" onclick="previewImage('${w.texture_path}')" alt="превью">`;
    } else if (w.type === '3d_model' && w.model_path) {
      previewHtml = `<span class="preview-model" onclick="previewModel('${w.model_path}')">3D-модель</span>`;
    } else {
      previewHtml = '<span style="color:var(--text-secondary);">—</span>';
    }

    const statusClass = w.status === 'approved' ? 'status-approved' : (w.status === 'rejected' ? 'status-rejected' : 'status-pending');

    tr.innerHTML = `
      <td>${w.id}</td><td>${w.username}</td><td>${w.title}</td>
      <td>${w.type === '3d_model' ? '3D-модель' : 'Картина'}</td>
      <td class="${statusClass}">${w.status}</td>
      <td>${previewHtml}</td>
      <td>
        ${w.status === 'pending' ? `
          <button class="btn" onclick="moderate(${w.id},'approve')">Одобрить</button>
          <button class="btn btn-danger" onclick="moderate(${w.id},'reject')">Отклонить</button>
        ` : ''}
        <button class="btn btn-danger" onclick="deleteWork(${w.id})" style="margin-left:5px;">Удалить</button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

async function moderate(id, action) {
  await apiPost('api/moderate_work.php', { work_id: id, action });
  loadWorks();
}

async function deleteWork(id) {
  if (!confirm('Удалить работу навсегда? Это действие нельзя отменить.')) return;
  await apiPost('api/delete_work.php', { work_id: id });
  loadWorks();
}

// Предпросмотр картин
function previewImage(src) {
  document.getElementById('preview-img').src = src;
  document.getElementById('preview-img').style.display = 'block';
  document.getElementById('preview-3d-container').style.display = 'none';
  document.getElementById('preview-modal').style.display = 'block';
}

// Предпросмотр 3D модели (динамический импорт)
async function previewModel(modelPath) {
  const modal = document.getElementById('preview-modal');
  const container = document.getElementById('preview-3d-container');
  modal.style.display = 'block';
  document.getElementById('preview-img').style.display = 'none';
  container.style.display = 'block';
  container.innerHTML = '';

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
  container.appendChild(renderer.domElement);

  scene.add(new THREE.AmbientLight(0x888888));
  const dir = new THREE.DirectionalLight(0xffffff, 0.4);
  dir.position.set(1, 1, 1);
  scene.add(dir);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.update();

  const loader = new GLTFLoader();
  loader.load(modelPath,
    gltf => {
      const model = gltf.scene;
      const box = new THREE.Box3().setFromObject(model);
      const center = box.getCenter(new THREE.Vector3());
      const size = box.getSize(new THREE.Vector3());
      const maxDim = Math.max(size.x, size.y, size.z);
      model.position.sub(center);
      model.scale.setScalar(2 / maxDim);
      scene.add(model);
    },
    undefined,
    err => console.error(err)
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
}

function closePreview() {
  document.getElementById('preview-modal').style.display = 'none';
}

// ========== ПОЛЬЗОВАТЕЛИ ==========
async function loadUsers() {
  const res = await fetch('api/get_users.php');
  const data = await res.json();
  const tbody = document.querySelector('#users-table tbody');
  tbody.innerHTML = '';
  data.users.forEach(u => {
    const tr = document.createElement('tr');
    const statusText = u.banned ? 'Забанен' : 'Активен';
    const statusColor = u.banned ? '#ff4d4d' : '#34d399';
    tr.innerHTML = `
      <td>${u.id}</td><td>${u.username}</td><td>${u.email}</td>
      <td>${u.role}</td>
      <td style="color:${statusColor}">${statusText}</td>
      <td>
        ${u.banned ?
          `<button class="btn" onclick="banUser(${u.id},'unban')">Разбанить</button>` :
          `<button class="btn btn-danger" onclick="banUser(${u.id},'ban')">Забанить</button>`
        }
      </td>
    `;
    tbody.appendChild(tr);
  });
}

async function banUser(userId, action) {
  await apiPost('api/ban_user.php', { user_id: userId, action });
  loadUsers();
}

// Стартовая загрузка
loadWorks();
</script>
</body>
</html>