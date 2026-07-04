/**
 * LFCLUB App Router
 * Handles seamless page transitions to keep Spotify audio playing.
 */

const AppRouter = {
    viewport: null,

    init() {
        this.viewport = document.getElementById('app-viewport');
        if (!this.viewport) return;

        // --- Intercept Navigation ---
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (link && link.href && link.href.startsWith(window.location.origin)) {
                // Ignore explicit non-ajax links
                if (link.hasAttribute('data-no-ajax') || link.classList.contains('no-ajax')) return;

                const url = new URL(link.href);
                const filename = url.pathname.split('/').pop() || 'index.php';
                
                // Normalización robusta de directorios para evitar secuestros entre apps hermanas
                const getCurrentDir = (path) => {
                    const parts = path.split('/');
                    if (parts[parts.length - 1].includes('.')) parts.pop(); // Quitar archivo si existe
                    else if (parts[parts.length - 1] === '') parts.pop();   // Quitar slash final si existe
                    return parts.join('/') + '/';
                };

                const currentDir = getCurrentDir(window.location.pathname);
                const targetDir = getCurrentDir(url.pathname);

                console.log('Router check:', { currentDir, targetDir, filename });

                // Interceptar SOLAMENTE si es interno a la app actual (mismo directorio y archivo php)
                if (currentDir === targetDir && filename.endsWith('.php')) {
                    e.preventDefault();
                    this.navigateTo(link.href);
                }
            }
        });

        // --- Handle Back/Forward ---
        window.addEventListener('popstate', (e) => {
            this.loadPage(window.location.href, window.location.hash, false);
        });

        // --- Load Initial Page ---
        const urlParams = new URLSearchParams(window.location.search);
        const page = urlParams.get('p') || 'home';
        // En la carga inicial, pasamos el hash que tenga el navegador
        this.loadPage(page + '.php', window.location.hash, false);
    },

    navigateTo(url) {
        if (url === window.location.href) return;
        const newUrlObj = new URL(url, window.location.href);
        this.loadPage(url, newUrlObj.hash, true);
    },

    async loadPage(url, explicitHash = '', pushState = true) {
        if (this.viewport.classList.contains('loading')) return;
        this.viewport.classList.add('loading');

        try {
            let fetchUrl = url;
            const absoluteUrlObj = new URL(url, window.location.href);
            let displayUrl = absoluteUrlObj.href;

            // Si la URL apunta a index.php, extraemos hacia dónde debemos apuntar el fetch
            if (absoluteUrlObj.pathname.endsWith('index.php')) {
                const p = absoluteUrlObj.searchParams.get('p') || 'home';
                let basePath = absoluteUrlObj.pathname.replace('index.php', '');
                fetchUrl = absoluteUrlObj.origin + basePath + p + '.php';
            }
            // Si la URL apunta a archivo.php (que no sea index), traducimos la URL visible
            else if (absoluteUrlObj.pathname.endsWith('.php')) {
                const parts = absoluteUrlObj.pathname.split('/');
                const filename = parts.pop();
                const pageName = filename.replace('.php', '');
                const basePath = parts.join('/') + '/';
                // Calculamos la URL "bonita" y segura para el navegador
                displayUrl = absoluteUrlObj.origin + basePath + 'index.php?p=' + pageName + (explicitHash || absoluteUrlObj.hash);
            }

            // Añadimos un cache-buster AJAX-only para evitar que Safari/Chrome devuelvan 
            // el chunk parcial cuando refrescamos la página
            const ajaxFetchUrl = new URL(fetchUrl, window.location.href);
            ajaxFetchUrl.searchParams.set('_ajax', Date.now());

            console.log('Fetching absolute fragment:', ajaxFetchUrl.href);

            const response = await fetch(ajaxFetchUrl.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Cache-Control': 'no-cache' }
            });

            if (!response.ok) throw new Error('Status ' + response.status);

            const html = await response.text();

            // Inject content
            this.viewport.innerHTML = html;

            this.viewport.scrollTo({ top: 0, behavior: 'auto' });
            window.scrollTo({ top: 0, behavior: 'auto' });

            // Reinicializar scripts
            const scripts = this.viewport.querySelectorAll('script');
            scripts.forEach(oldScript => {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                oldScript.parentNode.replaceChild(newScript, oldScript);
            });

            // Actualizamos la URL en el navegador con el formato index.php?p=...
            if (pushState) {
                history.pushState(null, '', displayUrl);
            }

            const hashToUse = explicitHash || absoluteUrlObj.hash;
            this.reinitScripts(fetchUrl, hashToUse);

            if (hashToUse) {
                if (fetchUrl.includes('menu.php')) {
                    this.viewport.scrollTo({ top: 0, behavior: 'auto' });
                    return;
                }
                setTimeout(() => {
                    const target = document.querySelector(hashToUse);
                    if (target) target.scrollIntoView({ behavior: 'smooth' });
                }, 200);
            } else {
                this.viewport.scrollTo({ top: 0, behavior: 'auto' });
                window.scrollTo({ top: 0, behavior: 'auto' });
            }

        } catch (error) {
            console.error('Navigation Error:', error);
            this.viewport.innerHTML = `
            <div style="padding: 50px; text-align: center; color: white; background: #962016; margin: 20px; border-radius: 20px; font-family: 'League Spartan', sans-serif;">
                <h2 style="font-size: 24px; margin-bottom: 10px;">¡Aviso del Sistema!</h2>
                <p style="font-size: 16px;">Ocurrió un error cargando el contenido.</p>
                <div style="font-size: 11px; opacity: 0.7; margin-top: 10px;">[${error.message}]</div>
                <button onclick="window.location.href='index.php'" style="margin-top: 20px; padding: 10px 20px; background: white; color: #962016; outline: none; border: none; border-radius: 10px; cursor: pointer; font-weight: bold;">Ir a Inicio Seguro &rarr;</button>
            </div>`;
        } finally {
            this.viewport.classList.remove('loading');
        }
    },

    reinitScripts(fetchUrl, hash) {
        let path = fetchUrl.split('/').pop().split('?')[0].split('#')[0];

        if (path === 'index.php') {
            const urlObj = new URL(fetchUrl, window.location.origin);
            path = (urlObj.searchParams.get('p') || 'home') + '.php';
        }

        console.log('Re-initializing scripts for fragment:', path, 'with hash:', hash);
        
        // Atributo para seguimiento de página en CSS
        document.body.dataset.page = path.replace('.php', '');

        if (path === 'home.php') {
            if (typeof initHome === 'function') initHome();
        } else if (path === 'menu.php') {
            if (typeof initMenu === 'function') initMenu(hash);
        }
    },
};

document.addEventListener('DOMContentLoaded', () => AppRouter.init());
