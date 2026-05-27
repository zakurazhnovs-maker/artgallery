<?php require_once 'includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Арт-галерея</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  html, body { margin: 0; height: 100%; overflow: hidden; }
  #gallery-container { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; }
  #auth-overlay { transition: opacity 0.3s ease; }
  .hint {
    position: fixed; bottom: 20px; left: 20px; color: var(--text-secondary);
    font-size: 0.8rem; background: rgba(0,0,0,0.5); padding: 6px 12px;
    border-radius: 6px; z-index: 30; pointer-events: none;
  }
  #detail-modal {
    display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9); z-index: 200; justify-content: center;
    align-items: center; flex-direction: column;
  }
  #detail-modal img { max-width: 80%; max-height: 60vh; border-radius: 12px; margin-bottom: 20px; }
  #detail-modal h2 { color: white; margin: 10px 0; }
  #detail-modal p { color: #aaa; margin: 5px 0; max-width: 600px; }
  #detail-likes { margin-top: 15px; }
  #detail-views { margin-top: 5px; color: var(--text-secondary); font-size: 1.2rem; }
  .close-modal {
    position: absolute; top: 30px; right: 30px; background: rgba(255,255,255,0.1);
    border: none; color: white; font-size: 24px; width: 40px; height: 40px;
    border-radius: 50%; cursor: pointer;
  }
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
<div id="gallery-container"></div>
<nav></nav>

<!-- Оверлей авторизации -->
<div id="auth-overlay" class="<?= isLoggedIn() ? 'hidden' : 'active' ?>">
  <div class="auth-card">
    <?php if (isLoggedIn()): ?>
      <h2 style="text-align:center;"><?= htmlspecialchars($_SESSION['username']) ?></h2>
      <a href="profile.php" class="btn" style="display:block; margin-top:1rem;">Личный кабинет</a>
    <?php else: ?>
      <h2 style="text-align:center;">Вход</h2>
      <div id="error-container" class="alert hidden"></div>
      <div id="login-form">
        <div class="form-group">
          <label>Логин</label>
          <input type="text" id="login-username" placeholder="Ваш логин">
        </div>
        <div class="form-group">
          <label>Пароль</label>
          <input type="password" id="login-password" placeholder="Пароль">
        </div>
        <button class="btn" id="login-btn" style="width:100%;">Войти</button>
        <p class="text-center" style="margin-top:1rem; font-size:0.85rem;">
          <a href="#" id="show-register" style="color:var(--text-secondary);">Создать аккаунт</a>
        </p>
      </div>
      <div id="register-form" class="hidden">
        <div class="form-group">
          <label>Логин</label>
          <input type="text" id="reg-username" placeholder="Логин">
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" id="reg-email" placeholder="email@example.com">
        </div>
        <div class="form-group">
          <label>Пароль</label>
          <input type="password" id="reg-password" placeholder="Пароль">
        </div>
        <button class="btn" id="register-btn" style="width:100%;">Зарегистрироваться</button>
        <p class="text-center" style="margin-top:1rem; font-size:0.85rem;">
          <a href="#" id="show-login" style="color:var(--text-secondary);">Уже есть аккаунт</a>
        </p>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="hint">кликните для управления (WASD)</div>

<!-- Модальное окно детального просмотра картины -->
<div id="detail-modal">
  <button class="close-modal" onclick="document.getElementById('detail-modal').style.display='none'">✕</button>
  <img id="detail-img" src="" alt="">
  <h2 id="detail-title"></h2>
  <p id="detail-author"></p>
  <p id="detail-description"></p>
  <div id="detail-likes"></div>
  <div id="detail-views"></div>
</div>

<script type="module">
import { initGallery } from './assets/js/gallery3d.js';
initGallery(document.getElementById('gallery-container'), { backgroundMode: true });
</script>
<script src="assets/js/main.js"></script>
<script>
  <?php if (!isLoggedIn()): ?>
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');
  const errorContainer = document.getElementById('error-container');

  document.getElementById('show-register').addEventListener('click', e => {
    e.preventDefault();
    loginForm.classList.add('hidden');
    registerForm.classList.remove('hidden');
    errorContainer.classList.add('hidden');
  });
  document.getElementById('show-login').addEventListener('click', e => {
    e.preventDefault();
    registerForm.classList.add('hidden');
    loginForm.classList.remove('hidden');
    errorContainer.classList.add('hidden');
  });

  document.getElementById('login-btn').addEventListener('click', async () => {
    errorContainer.classList.add('hidden');
    const username = document.getElementById('login-username').value.trim();
    const password = document.getElementById('login-password').value.trim();
    if(!username || !password) {
      errorContainer.textContent = 'Введите логин и пароль';
      errorContainer.classList.remove('hidden');
      return;
    }
    const res = await apiPost('api/login.php', { username, password });
    if (res.success) {
      location.reload();
    } else {
      errorContainer.textContent = res.errors ? res.errors.join(', ') : 'Ошибка входа';
      errorContainer.classList.remove('hidden');
    }
  });

  document.getElementById('register-btn').addEventListener('click', async () => {
    errorContainer.classList.add('hidden');
    const username = document.getElementById('reg-username').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const password = document.getElementById('reg-password').value.trim();
    if(!username || !email || !password) {
      errorContainer.textContent = 'Заполните все поля';
      errorContainer.classList.remove('hidden');
      return;
    }
    const res = await apiPost('api/register.php', { username, email, password });
    if (res.success) {
      // Успешная регистрация – сразу перезагружаемся, пользователь уже в системе
      location.reload();
    } else {
      errorContainer.textContent = res.errors ? res.errors.join(', ') : 'Ошибка регистрации';
      errorContainer.classList.remove('hidden');
    }
  });
  <?php endif; ?>
</script>
</body>
</html>