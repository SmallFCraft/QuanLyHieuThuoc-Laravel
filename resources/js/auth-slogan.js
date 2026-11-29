/**
 * Rotator slogan trên cột ảnh của trang auth.
 *
 * Các cặp đã render sẵn trong Blade, xếp chồng bằng grid; script chỉ hoán đổi
 * class is-active theo chu kỳ. Không JS: cặp đầu hiển thị tĩnh nhờ class trong
 * markup. prefers-reduced-motion: script không chạy, CSS cũng không animate
 * (khối @media no-preference) — trang đứng yên ở cặp đầu.
 */

const HOLD_MS = 3000;
const MOVE_MS = 480;

document.querySelectorAll('[data-auth-rotator]').forEach((rotator) => {
    const pairs = Array.from(rotator.querySelectorAll('.auth-visual-pair'));
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (pairs.length < 2 || reduced.matches) {
        return;
    }

    let current = 0;
    setInterval(() => {
        const outgoing = pairs[current];
        current = (current + 1) % pairs.length;
        const incoming = pairs[current];

        outgoing.classList.remove('is-active');
        incoming.classList.add('is-active');
    }, HOLD_MS + MOVE_MS);
});
