/**
 * Antrian realtime (PDF §C.4).
 *
 * Halaman sudah dirender server dengan nomor yang benar. Skrip ini hanya
 * MENAMBAL sel nomor ketika event masuk, sehingga tanpa Reverb/WebSocket
 * tabel tetap benar dan halaman tetap berfungsi.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Echo) {
        return;
    }

    window.Echo.channel('antrian').listen('.antrian.diperbarui', (event) => {
        if (event?.id_jadwal === undefined || event?.id_jadwal === null) {
            return;
        }

        const sel = document.querySelectorAll(
            `[data-jadwal-id="${event.id_jadwal}"]`
        );

        sel.forEach((node) => {
            // Sel tabel memakai <span>; kartu banner memakai teks langsung.
            const badge = node.querySelector('span');

            if (badge) {
                badge.textContent = event.nomor ?? '-';
                badge.className = 'px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-semibold';
            } else {
                node.textContent = event.nomor ?? '-';
            }
        });
    });
});
