<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Галерея</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  html, body { margin: 0; height: 100%; overflow: hidden; }
  #gallery-container { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; }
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

  #detail-description {
  max-height: 80px;
  overflow-y: auto;
  word-break: break-word;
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
<nav></nav>
<div id="gallery-container"></div>
<div class="hint">кликните для управления (WASD)</div>

<!-- Модальное окно детального просмотра картины -->
<div id="detail-modal">
  <button class="close-modal" onclick="document.getElementById('detail-modal').style.display='none'">✕</button>
  <img id="detail-img" src="" alt="">
  <h2 id="detail-title"></h2>
  <p id="detail-author"></p>
  <p id="detail-description"></p>
  <div style="position: fixed; bottom: 20px; right: 30px; display: flex; align-items: center; gap: 1rem; z-index: 210;">
  <div id="detail-views" style="color: var(--text-secondary); font-size: 1.2rem;"></div>
  <div id="detail-likes"></div>
</div>  

<script type="module">
import { initGallery } from './assets/js/gallery3d.js';
initGallery(document.getElementById('gallery-container'), { backgroundMode: false });
</script>
<script src="assets/js/main.js"></script>
</body>
</html>