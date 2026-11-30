<style>
    html.lenis, html.lenis body { height: auto; }
    .lenis.lenis-smooth { scroll-behavior: auto !important; }
    .lenis.lenis-smooth [data-lenis-prevent] { overscroll-behavior: contain; }
    .lenis.lenis-stopped { overflow: hidden; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/lenis@1.3.27/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@latest/dist/motion.js"></script>
<script>
    (function () {
        function isVisibleInLayout(el) {
            let cur = el;
            while (cur && cur !== document.body) {
                const style = window.getComputedStyle(cur);
                if (style.display === 'none' || style.visibility === 'hidden') return false;
                cur = cur.parentElement;
            }
            return true;
        }

        function initSippAnimations() {
            // Cegah scroll inside modal/sidebar dibajak Lenis
            document.querySelectorAll('[x-show], aside nav, #qr-reader, #modalOverlay').forEach((el) => {
                if (!el.hasAttribute('data-lenis-prevent')) {
                    el.setAttribute('data-lenis-prevent', '');
                }
            });

            let scrollRootEl = null;

            // 1. Lenis Smooth Scroll + GSAP ScrollTrigger sync
            if (window.Lenis && window.gsap && window.ScrollTrigger && !window.__lenisReady) {
                gsap.registerPlugin(ScrollTrigger);
                let lenisOptions = {
                    duration: 1.15,
                    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
                    smoothWheel: true,
                };

                if (window.__lenisContainer) {
                    const wrapper = document.querySelector(window.__lenisContainer.wrapper);
                    const content = document.querySelector(window.__lenisContainer.content);
                    if (wrapper && content) {
                        scrollRootEl = wrapper;
                        lenisOptions.wrapper = wrapper;
                        lenisOptions.content = content;
                        ScrollTrigger.defaults({ scroller: wrapper });
                    }
                }

                const lenis = new Lenis(lenisOptions);
                window.__lenis = lenis;
                window.__lenisReady = true;
                lenis.on('scroll', ScrollTrigger.update);
                gsap.ticker.add((time) => lenis.raf(time * 1000));
                gsap.ticker.lagSmoothing(0);
            }

            // 2. GSAP + ScrollTrigger: Judul muncul per kata saat di-scroll
            if (window.gsap && window.ScrollTrigger) {
                gsap.registerPlugin(ScrollTrigger);
                document.querySelectorAll('main h1, main h2, main h3, body > div h1, body > div h2, header h1, .reveal-words').forEach((el) => {
                    if (el.dataset.wordsInit) return;
                    if (el.hasAttribute('x-text') || el.closest('[x-show], footer, nav, .leaflet-container, #qr-reader')) return;
                    if (!isVisibleInLayout(el)) return;

                    el.dataset.wordsInit = '1';
                    const originalNodes = Array.from(el.childNodes);
                    const fragment = document.createDocumentFragment();

                    originalNodes.forEach((node) => {
                        if (node.nodeType === Node.TEXT_NODE) {
                            node.textContent.split(/(\s+)/).forEach((part) => {
                                if (!part) return;
                                if (/^\s+$/.test(part)) {
                                    fragment.appendChild(document.createTextNode(' '));
                                } else {
                                    const outer = document.createElement('span');
                                    outer.className = 'inline-block overflow-hidden align-bottom';
                                    const inner = document.createElement('span');
                                    inner.className = 'gsap-word inline-block will-change-transform';
                                    inner.textContent = part;
                                    outer.appendChild(inner);
                                    fragment.appendChild(outer);
                                }
                            });
                        } else {
                            fragment.appendChild(node.cloneNode(true));
                        }
                    });

                    el.innerHTML = '';
                    el.appendChild(fragment);

                    const words = el.querySelectorAll('.gsap-word');
                    if (words.length) {
                        gsap.fromTo(
                            words,
                            { yPercent: 115, opacity: 0 },
                            {
                                yPercent: 0,
                                opacity: 1,
                                duration: 0.65,
                                stagger: 0.055,
                                ease: 'power3.out',
                                scrollTrigger: {
                                    trigger: el,
                                    start: 'top 93%',
                                    once: true,
                                },
                            }
                        );
                    }
                });
                ScrollTrigger.refresh();
            }

            // 3. Motion: Animasi masuk card dan hover interaktif
            if (window.Motion) {
                const { animate, inView } = window.Motion;
                const cardCandidates = document.querySelectorAll(
                    'main div[class*="rounded-2xl"], main div[class*="rounded-3xl"], main a[class*="rounded-2xl"], body > div[class*="rounded-2xl"], body > div[class*="rounded-3xl"], .motion-card'
                );

                let cardIdx = 0;
                cardCandidates.forEach((card) => {
                    if (card.dataset.motionCard) return;
                    if (card.closest('[x-show], nav, footer, .leaflet-container, #qr-reader')) return;
                    if (card.parentElement && card.parentElement.closest('[data-motion-card]')) return;
                    if (!isVisibleInLayout(card)) return;

                    const rect = card.getBoundingClientRect();
                    if (rect.width < 120 || rect.height < 56) return;

                    const hasMapOrQr = card.querySelector('#liveMap, #driverLiveMap, #qr-reader, .leaflet-container');
                    card.dataset.motionCard = '1';
                    card.style.transitionProperty = 'color, background-color, border-color, box-shadow';

                    const delay = Math.min((cardIdx % 6) * 0.05, 0.25);
                    cardIdx++;

                    card.style.opacity = '0';
                    card.style.transform = 'translateY(18px)';

                    inView(
                        card,
                        () => {
                            animate(
                                card,
                                { opacity: [0, 1], y: [18, 0] },
                                { duration: 0.45, delay, easing: [0.22, 1, 0.36, 1] }
                            );
                        },
                        scrollRootEl ? { root: scrollRootEl, amount: 0.04 } : { amount: 0.04 }
                    );

                    if (!hasMapOrQr) {
                        card.addEventListener('mouseenter', () => {
                            animate(card, { y: -3, scale: 1.008 }, { duration: 0.2, easing: 'ease-out' });
                        });
                        card.addEventListener('mouseleave', () => {
                            animate(card, { y: 0, scale: 1 }, { duration: 0.2, easing: 'ease-out' });
                        });
                    }
                });

                document.querySelectorAll('button[type="submit"], main a[class*="rounded-xl"], body > div a[class*="rounded-xl"], .motion-tile').forEach((btn) => {
                    if (btn.dataset.motionTile) return;
                    if (btn.closest('nav, footer, .leaflet-container')) return;
                    btn.dataset.motionTile = '1';
                    btn.style.transitionProperty = 'color, background-color, border-color, box-shadow';

                    btn.addEventListener('mouseenter', () => {
                        animate(btn, { y: -2, scale: 1.02 }, { duration: 0.16, easing: 'ease-out' });
                    });
                    btn.addEventListener('mouseleave', () => {
                        animate(btn, { y: 0, scale: 1 }, { duration: 0.16, easing: 'ease-out' });
                    });
                    btn.addEventListener('mousedown', () => {
                        animate(btn, { scale: 0.97 }, { duration: 0.09 });
                    });
                    btn.addEventListener('mouseup', () => {
                        animate(btn, { scale: 1.02 }, { duration: 0.1 });
                    });
                });
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            requestAnimationFrame(initSippAnimations);
        });
        document.addEventListener('alpine:initialized', () => {
            requestAnimationFrame(initSippAnimations);
        });
    })();
</script>
