import { Controller } from '@hotwired/stimulus';

/*
 * Shellcraft-Ablauf (flow): „Nochmal abspielen“ startet die Pfeil-Animationen von vorn – auch die der Nachrichten,
 * die nach einer beantworteten Frage still stehen (.is-static).
 */
export default class extends Controller {
    replay() {
        this.element.querySelectorAll('.sc-flow__msg').forEach((message, i) => {
            message.classList.remove('is-static');
            message.style.setProperty('--t', String(i));
            message.getAnimations({ subtree: true }).forEach((animation) => {
                animation.cancel();
                animation.play();
            });
        });
    }
}
