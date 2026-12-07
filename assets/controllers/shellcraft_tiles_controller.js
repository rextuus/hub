import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft-Modulkacheln: weiches Licht folgt der Maus (--mx/--my), und jede Szene (.sc-anim) spielt einmal, wenn
 * ihre Kachel ins Bild kommt (.is-playing). Solange die Maus darauf liegt, läuft sie per CSS weiter. Ohne JS oder mit
 * „Bewegung reduzieren“ bleibt das Standbild stehen.
 */
const INTRO_MS = 6500;

export default class extends Controller {
    connect() {
        this.timers = [];
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            return;
        }
        this.observer = new IntersectionObserver((entries) => {
            let order = 0;
            entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
                this.observer.unobserve(entry.target);
                this.play(entry.target, order++ * 180);
            });
        }, { threshold: 0.6 });
        this.element.querySelectorAll('.sc-anim').forEach((scene) => this.observer.observe(scene));
    }

    disconnect() {
        this.observer?.disconnect();
        this.timers.forEach(clearTimeout);
    }

    play(scene, delay) {
        this.timers.push(setTimeout(() => {
            scene.classList.add('is-playing');
            this.timers.push(setTimeout(() => scene.classList.remove('is-playing'), INTRO_MS));
        }, delay));
    }

    track(event) {
        const tile = event.currentTarget;
        const box = tile.getBoundingClientRect();
        tile.style.setProperty('--mx', `${event.clientX - box.left}px`);
        tile.style.setProperty('--my', `${event.clientY - box.top}px`);
    }
}
