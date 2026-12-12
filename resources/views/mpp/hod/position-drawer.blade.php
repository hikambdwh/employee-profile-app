<dialog id="position-drawer" class="position-drawer" aria-labelledby="drawer-title">
    <header><h2 id="drawer-title">Position management</h2>
        <form method="dialog"><button class="kanmo-btn-secondary" autofocus>Close</button></form>
    </header>
    <iframe title="Position management form"></iframe>
</dialog>
<script type="module">
    const drawer = document.querySelector('#position-drawer');
    const frame = drawer.querySelector('iframe');
    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-position-drawer]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const url = new URL(link.href);
        url.searchParams.set('panel', '1');
        frame.src = url;
        drawer.showModal();
    });
    frame.addEventListener('load', () => {
        if (!drawer.open || frame.contentWindow.location.pathname !== location.pathname) return;
        const message = frame.contentDocument.querySelector('.mpp-flash')?.textContent;
        if (message) sessionStorage.setItem('mpp-position-message', message);
        location.reload();
    });
    drawer.addEventListener('close', () => frame.removeAttribute('src'));
</script>
