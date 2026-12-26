import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const from = {
    fondu: { autoAlpha: 0 },
    gauche: { autoAlpha: 0, x: -48 },
    droite: { autoAlpha: 0, x: 48 },
    zoom: { autoAlpha: 0, scale: 0.94 },
};

export function animate() {
    // Only what is still below the screen: nothing already read may disappear.
    document.querySelectorAll('[data-entree]').forEach((element) => {
        if (element.getBoundingClientRect().top < window.innerHeight) return;

        const targets = element.dataset.suite === undefined ? element : element.children;
        gsap.from(targets, {
            ...from[element.dataset.entree],
            duration: 0.45,
            ease: 'power2.out',
            stagger: 0.06,
            clearProps: 'all',
            scrollTrigger: { trigger: element, start: 'top 88%', once: true },
        });
    });

    document.querySelectorAll('[data-parallaxe]').forEach((image) => {
        gsap.fromTo(image, { yPercent: -6, scale: 1.12 }, {
            yPercent: 6,
            ease: 'none',
            scrollTrigger: { trigger: image.parentElement, start: 'top bottom', end: 'bottom top', scrub: true },
        });
    });
}
