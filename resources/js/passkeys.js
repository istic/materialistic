import { Passkeys } from '@laravel/passkeys';

const errorBox = () => document.getElementById('passkey-error');
const show = (e) => {
    errorBox().textContent = e?.message ?? 'Passkey request failed.';
};

document.getElementById('passkey-login')?.addEventListener('click', async () => {
    try {
        const response = await Passkeys.verify({ remember: true });
        window.location.href = response?.redirect ?? '/dashboard';
    } catch (e) {
        show(e);
    }
});

document.getElementById('passkey-register')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
        await Passkeys.register({ name: event.target.elements.name.value });
        window.location.reload();
    } catch (e) {
        show(e);
    }
});
