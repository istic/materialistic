// Profile page: make "Add to Materialistic" easy to install.
//
// Browsers do not let a page create a bookmark from script (window.external.AddFavorite only ever
// worked in old Internet Explorer; Firefox removed sidebar.addPanel). So a click does NOT run the
// bookmarklet here (that would only reload the add-campaign form). Instead it tries the legacy
// API where one exists, and otherwise copies the bookmarklet and explains the two-step install.
// Dragging the link to the bookmarks bar keeps working: only the click is intercepted.

const link = document.querySelector('a[data-bookmarklet]');
const status = document.querySelector('[data-bookmarklet-status]');
const code = document.querySelector('[data-bookmarklet-code]');

if (link && status && code) {
    const title = link.dataset.bookmarkTitle ?? 'Add to Materialistic';
    const isApple = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
    const shortcut = isApple ? '⌘D' : 'Ctrl+D';

    link.addEventListener('click', async (event) => {
        event.preventDefault();

        const script = link.getAttribute('href');

        if (window.external && typeof window.external.AddFavorite === 'function') {
            try {
                window.external.AddFavorite(script, title);
                status.textContent = 'Added to your favourites.';

                return;
            } catch {
                // Fall through to the copy instructions.
            }
        }

        try {
            await navigator.clipboard.writeText(script);
            code.hidden = true;
            status.textContent = `Copied. Press ${shortcut} to bookmark this page, then edit the bookmark: name it "${title}" and paste the copied text as its address.`;
        } catch {
            code.hidden = false;
            code.focus();
            code.select();
            status.textContent = `Your browser blocked copying. Copy the text in the box below, press ${shortcut} to bookmark this page, then paste it as the bookmark's address and name it "${title}".`;
        }
    });
}
