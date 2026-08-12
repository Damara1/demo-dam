/* Shared helpers */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert').forEach((el) => {
        setTimeout(() => {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 5000);
    });
});

function qs(sel, root = document) { return root.querySelector(sel); }
function qsa(sel, root = document) { return [...root.querySelectorAll(sel)]; }

function formatNum(n) {
    return Number(n || 0).toLocaleString();
}

async function fetchJSON(url) {
    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('Request failed');
    return res.json();
}
