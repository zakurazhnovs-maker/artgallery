async function apiPost(url, body) {
    const opts = { method: 'POST' };
    if (body instanceof FormData) {
        opts.body = body;
    } else {
        opts.headers = { 'Content-Type': 'application/json' };
        opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    return await res.json();
}

async function checkAuth() {
    try {
        const res = await fetch('api/get_profile.php');
        if (!res.ok) return null;
        const data = await res.json();
        return data.success ? data.user : null;
    } catch (e) { return null; }
}

async function logout() {
    await fetch('api/logout.php');
    window.location.href = 'index.php';
}

document.addEventListener('DOMContentLoaded', async () => {
    const nav = document.querySelector('nav');
    if (!nav) return;
    const user = await checkAuth();

    // Формируем навигацию
    const links = `
        <a href="gallery.php">Галерея</a>
        <a href="3d-gallery.php">3D-модели</a>
        ${user ? `
            <a href="profile.php">${user.username}</a>
            ${user.role === 'admin' ? '<a href="admin.php">Админка</a>' : ''}
            <a href="#" onclick="logout()">Выйти</a>
        ` : `
            <a href="index.php">Войти</a>
        `}
    `;

    nav.innerHTML = `
        <div class="nav-brand">Арт-галерея</div>
        <button class="burger" id="burger-btn" aria-label="Меню">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="nav-links" id="nav-links">
            ${links}
        </div>
    `;

    // Бургер‑меню
    const burgerBtn = document.getElementById('burger-btn');
    const navLinks = document.getElementById('nav-links');
    if (burgerBtn && navLinks) {
        burgerBtn.addEventListener('click', () => {
            burgerBtn.classList.toggle('active');
            navLinks.classList.toggle('open');
        });

        // Закрывать меню при клике на ссылку
        navLinks.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                burgerBtn.classList.remove('active');
                navLinks.classList.remove('open');
            });
        });
    }
});