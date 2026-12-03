'use strict';

/* ─────────────────────────────────────────────
   Turbo Drive remplace le <body> sans recharger la page : "load" ne se
   déclenche donc qu'une fois. "turbo:load" se déclenche au chargement
   initial ET après chaque navigation Turbo, on ré-exécute tout ici.
───────────────────────────────────────────── */
document.addEventListener('turbo:load', function () {
    _hidePreloader();
    _initStickyNavbar();
    _initFullHeightSections();
    _initStatCounters();
    _initTooltips();
    _initCoursesSwiper();
    _initTestimonialsSwiper();
    _initFacebookPlugins();
});

/* ─────────────────────────────────────────────
   Plugins Facebook Page (div.fb-page)
   Le SDK n'analyse le DOM (xfbml) qu'une seule fois, à son chargement : avec
   Turbo, les .fb-page des pages visitées ensuite ne seraient jamais rendus
   (visible seulement après un rechargement complet). Le SDK est donc chargé une
   seule fois, dans <head> (non remplacé par Turbo), et on relance l'analyse à
   chaque navigation.
───────────────────────────────────────────── */
function _initFacebookPlugins() {
    if (!document.querySelector('.fb-page')) return;
    if (window.FB && window.FB.XFBML) {
        _parseFacebookPlugins();
        return;
    }
    // Chargement déjà en cours : il analysera la page courante une fois terminé.
    if (document.getElementById('facebook-jssdk')) return;
    var script = document.createElement('script');
    script.id = 'facebook-jssdk';
    script.async = true;
    script.crossOrigin = 'anonymous';
    script.src = 'https://connect.facebook.net/fr_FR/sdk.js#xfbml=1&version=v23.0';
    document.head.appendChild(script);
}

// Un widget déjà rendu est ignoré par parse() : on remet les .fb-page à leur
// état d'origine (vide), pour le cache Turbo comme pour un nouvel essai.
function _resetFacebookPlugins() {
    document.querySelectorAll('.fb-page').forEach(function (el) {
        el.innerHTML = '';
        el.removeAttribute('style');
        el.removeAttribute('fb-xfbml-state');
        el.removeAttribute('fb-iframe-plugin-query');
        el.classList.remove('fb_iframe_widget', 'fb_iframe_widget_fluid_desktop');
    });
}

function _parseFacebookPlugins() {
    window.FB.XFBML.parse();
    // Filet de sécurité : si un widget n'a toujours pas d'iframe, on retente une fois.
    setTimeout(function () {
        var empty = document.querySelectorAll('.fb-page:not(:has(iframe))');
        if (!empty.length || !window.FB || !window.FB.XFBML) return;
        empty.forEach(function (el) { el.innerHTML = ''; el.removeAttribute('fb-xfbml-state'); });
        window.FB.XFBML.parse();
    }, 4000);
}

document.addEventListener('turbo:before-cache', _resetFacebookPlugins);

/* ─────────────────────────────────────────────
   Loader
───────────────────────────────────────────── */
function _hidePreloader() {
    var preloader = document.getElementById('preloader');
    if (!preloader) {
        _initAOS();
        return;
    }
    setTimeout(function () {
        preloader.style.transition = 'opacity 0.5s ease';
        preloader.style.opacity = '0';
    }, 300);
    setTimeout(function () {
        preloader.style.display = 'none';
        _initAOS(); // AOS init après suppression du preloader
    }, 850);
}

/* ─────────────────────────────────────────────
   Navbar sticky (remplace jQuery affix BS3)
───────────────────────────────────────────── */
function _initStickyNavbar() {
    var header = document.querySelector('.header');
    if (!header) return;

    function onScroll() {
        if (window.scrollY > 100) {
            header.classList.add('affix');
        } else {
            header.classList.remove('affix');
        }
    }
    // Affectation directe (et non addEventListener) pour remplacer le
    // gestionnaire précédent au lieu de l'empiler à chaque navigation Turbo.
    window.onscroll = onScroll;
    onScroll();
}

/* ─────────────────────────────────────────────
   Sections pleine hauteur
───────────────────────────────────────────── */
function _initFullHeightSections() {
    function setHeights() {
        document.querySelectorAll('.js-height-full').forEach(function (el) {
            el.style.height = window.innerHeight + 'px';
        });
        document.querySelectorAll('.js-height-parent').forEach(function (el) {
            el.style.height = (el.parentElement ? el.parentElement.offsetHeight : 0) + 'px';
        });
    }
    setHeights();
    window.onresize = setHeights;
}

/* ─────────────────────────────────────────────
   Compteur de statistiques (stat-timer)
───────────────────────────────────────────── */
function _initStatCounters() {
    document.querySelectorAll('.stat-timer').forEach(function (el) {
        var target = parseInt(el.textContent.trim(), 10);
        if (isNaN(target)) return;
        el.textContent = '0';
        var step = Math.max(1, Math.ceil(target / 60));
        var current = 0;
        var interval = setInterval(function () {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(interval);
            }
            el.textContent = current;
        }, 25);
    });
}

/* ─────────────────────────────────────────────
   Bootstrap 5 Tooltips
───────────────────────────────────────────── */
function _initTooltips() {
    if (typeof bootstrap === 'undefined') return;
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });
}

/* ─────────────────────────────────────────────
   Swiper (carousel de cours — index uniquement)
───────────────────────────────────────────── */
var _coursesSwiper = null;
var _coursesObserver = null;
var _coursesFrames = null;

/* En mode loop, Swiper déplace les slides dans le DOM, et déplacer une <iframe>
   la recharge (blanc avant le rendu du post Facebook). Les iframes sont donc
   sorties des slides et placées dans une couche superposée que Swiper ne touche
   jamais ; chacune suit la position de sa slide (placeholder) à chaque frame. */
function _mountFacebookFrames(el) {
    var layer = document.createElement('div');
    layer.className = 'facebook-frames-layer';
    var pairs = [];
    el.querySelectorAll('.swiper-slide .facebook-post').forEach(function (box) {
        var iframe = box.querySelector('iframe');
        if (!iframe) return;
        layer.appendChild(iframe);
        pairs.push({ box: box, iframe: iframe });
    });
    el.appendChild(layer);

    var raf = null;
    function sync() {
        var origin = el.getBoundingClientRect();
        pairs.forEach(function (p) {
            var r = p.box.getBoundingClientRect();
            p.iframe.style.setProperty('width', r.width + 'px', 'important');
            p.iframe.style.transform = 'translate3d(' + (r.left - origin.left) + 'px,' + (r.top - origin.top) + 'px,0)';
        });
    }
    function loop() {
        sync();
        raf = requestAnimationFrame(loop);
    }
    loop();

    return {
        sync: sync,
        destroy: function () {
            cancelAnimationFrame(raf);
            pairs.forEach(function (p) {
                p.iframe.removeAttribute('style');
                p.box.appendChild(p.iframe);
            });
            layer.remove();
        },
    };
}

function _destroyCoursesSwiper() {
    if (_coursesObserver) {
        _coursesObserver.disconnect();
        _coursesObserver = null;
    }
    if (_coursesSwiper) {
        _coursesSwiper.destroy(true, true);
        _coursesSwiper = null;
    }
    if (_coursesFrames) {
        _coursesFrames.destroy();
        _coursesFrames = null;
    }
}

// Remet les iframes dans leurs slides avant que Turbo ne mette la page en cache.
document.addEventListener('turbo:before-cache', _destroyCoursesSwiper);

function _initCoursesSwiper() {
    var el = document.querySelector('.swiper-courses');
    if (!el || typeof Swiper === 'undefined') return;
    // Turbo remplace le DOM à chaque navigation : détruire l'instance
    // précédente évite de laisser tourner un autoplay sur un nœud détaché.
    _destroyCoursesSwiper();
    _coursesFrames = _mountFacebookFrames(el);
    _coursesSwiper = new Swiper(el, {
        loop: true,
        spaceBetween: 30,
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        breakpoints: {
            0: { slidesPerView: 1 },
            576: { slidesPerView: 2 },
            992: { slidesPerView: 3 },
        },
    });

    // L'autoplay ne tourne que lorsque le carrousel est visible.
    if (!('IntersectionObserver' in window)) return;
    var swiper = _coursesSwiper;
    swiper.autoplay.stop();
    _coursesObserver = new IntersectionObserver(function (entries) {
        if (swiper.destroyed) return;
        if (entries[0].isIntersecting) {
            swiper.autoplay.start();
        } else {
            swiper.autoplay.stop();
        }
    }, { threshold: 0.2 });
    _coursesObserver.observe(el);
}

/* ─────────────────────────────────────────────
   Swiper (témoignages — page Equi-Handi)
   Mêmes options que le carousel de cours, flèches scopées au conteneur.
   rewind (et non loop) : fonctionne quel que soit le nombre de témoignages.
───────────────────────────────────────────── */
var _testimonialsSwiper = null;
function _initTestimonialsSwiper() {
    var el = document.querySelector('.swiper-testimonials');
    if (!el || typeof Swiper === 'undefined') return;
    if (_testimonialsSwiper) {
        _testimonialsSwiper.destroy(true, true);
        _testimonialsSwiper = null;
    }
    var wrap = el.parentElement;
    _testimonialsSwiper = new Swiper(el, {
        rewind: true,
        spaceBetween: 30,
        navigation: {
            nextEl: wrap.querySelector('.swiper-button-next'),
            prevEl: wrap.querySelector('.swiper-button-prev'),
        },
        autoplay: {
            delay: 3000,
            disableOnInteraction: false,
        },
        breakpoints: {
            0: { slidesPerView: 1 },
            576: { slidesPerView: 2 },
            992: { slidesPerView: 3 },
        },
    });
}

/* ─────────────────────────────────────────────
   AOS (Animate On Scroll) — initialisé après le preloader
───────────────────────────────────────────── */
function _initAOS() {
    if (typeof AOS === 'undefined') return;
    AOS.init({
        once: true,
        duration: 800,
        offset: 80,
        easing: 'ease-out-cubic',
    });
}
