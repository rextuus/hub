import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft-Lektionsende: XP hochzählen und bei einer perfekten Lektion einmal Konfetti in ruhigen Farben.
 * Mit „Bewegung reduzieren“ steht sofort alles still da.
 */
export default class extends Controller {
    static targets = ['xp'];
    static values = { xp: Number, confetti: Boolean, colors: Array };

    connect() {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) {
            return;
        }
        if (this.hasXpTarget && this.xpValue > 0) {
            this.countUp();
        }
        if (this.confettiValue) {
            this.confetti();
        }
    }

    disconnect() {
        clearTimeout(this.startTimer);
        clearInterval(this.timer);
        this.layer?.remove();
    }

    countUp() {
        let shown = 0;
        this.xpTarget.textContent = '0';
        const step = Math.max(1, Math.round(this.xpValue / 40));
        this.startTimer = setTimeout(() => {
            this.timer = setInterval(() => {
                shown = Math.min(this.xpValue, shown + step);
                this.xpTarget.textContent = String(shown);
                if (shown >= this.xpValue) {
                    clearInterval(this.timer);
                }
            }, 25);
        }, 900);
    }

    confetti() {
        this.layer = document.createElement('div');
        this.layer.className = 'sc-confetti';
        this.layer.setAttribute('aria-hidden', 'true');
        const colors = this.colorsValue.length ? this.colorsValue : ['#3fb950'];
        for (let i = 0; i < 80; i++) {
            const piece = document.createElement('span');
            const size = 6 + Math.random() * 6;
            piece.style.left = `${Math.random() * 100}%`;
            piece.style.width = `${size}px`;
            piece.style.height = `${size * (0.4 + Math.random() * 0.8)}px`;
            piece.style.background = colors[i % colors.length];
            piece.style.animationDuration = `${2.4 + Math.random() * 2}s`;
            piece.style.animationDelay = `${0.5 + Math.random() * 1.2}s`;
            this.layer.appendChild(piece);
        }
        document.body.appendChild(this.layer);
        setTimeout(() => this.layer?.remove(), 6000);
    }
}
