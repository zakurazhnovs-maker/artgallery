<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>3D-модели — Галерея</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
  .models-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 2rem;
    max-width: 1200px;
    margin: 100px auto 40px;
    padding: 0 20px;
  }
  .model-card {
    background: var(--surface);
    backdrop-filter: blur(16px);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    text-align: center;
  }
  .model-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.6);
  }
  .model-card .preview {
    width: 100%;
    height: 180px;
    background: rgba(255,255,255,0.03);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-secondary);
    font-size: 2rem;
    position: relative;
  }
  .model-card .info {
    padding: 1rem;
  }
  .model-card .info h3 {
    font-weight: 500;
    margin-bottom: 0.3rem;
  }
  .model-card .info p {
    color: var(--text-secondary);
    font-size: 0.9rem;
  }

  #viewer-modal {
    display: none;
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9);
    z-index: 200;
  }
  #viewer-container {
    width: 100%;
    height: 100%;
  }
  #viewer-likes {
    position: absolute;
    top: 20px;
    left: 30px;
    z-index: 210;
  }
  #viewer-views {
    position: absolute;
    top: 70px; /* ниже лайков */
    left: 30px;
    z-index: 210;
    color: var(--text-secondary);
    font-size: 1.2rem;
  }
  .close-viewer {
    position: absolute;
    top: 20px; right: 30px;
    background: rgba(255,255,255,0.1);
    border: none;
    color: white;
    font-size: 28px;
    width: 44px; height: 44px;
    border-radius: 50%;
    cursor: pointer;
    z-index: 210;
  }
  #viewer-modal::after {
    content: '';
    position: absolute;
    top: 0; left: 0; width: 100%; height: 100%;
    background: radial-gradient(circle at center, transparent 60%, rgba(0,0,0,0.7) 100%);
    pointer-events: none;
    z-index: 5;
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
<div class="models-grid" id="models-grid"></div>

<div id="viewer-modal">
  <button class="close-viewer" id="close-viewer-btn">✕</button>
  <div id="viewer-likes"></div>
  <div id="viewer-views"></div>
  <div id="viewer-container"></div>
</div>

<script type="module" src="assets/js/models3d.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>