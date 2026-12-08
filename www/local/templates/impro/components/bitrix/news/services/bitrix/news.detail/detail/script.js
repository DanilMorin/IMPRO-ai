(function () {
    'use strict';

    function initDevSticky() {
        var section = document.getElementById('block-2');

        if (!section || section.dataset.devStickyInitialized === 'true') {
            return;
        }

        var sticky = section.querySelector('.dev-sticky-container');
        var startMarker = section.querySelector('.dev-sticky-start');
        var wrapper = section.querySelector('.dev-content-wrapper');
        var content = section.querySelector('#animated');
        var spacer = section.querySelector('.dev-scroll-spacer');

        if (!sticky || !startMarker || !wrapper || !content || !spacer) {
            return;
        }

        section.dataset.devStickyInitialized = 'true';

        var desktopMedia = window.matchMedia('(min-width: 871px)');
        var start = 0;
        var distance = 0;
        var ticking = false;

        function render() {
            ticking = false;

            if (!desktopMedia.matches || distance <= 0) {
                content.style.transform = '';
                return;
            }

            var progress = Math.min(1, Math.max(0, (window.pageYOffset - start) / distance));
            content.style.transform = 'translate3d(' + (-distance * progress) + 'px, 0, 0)';
        }

        function requestRender() {
            if (ticking) {
                return;
            }

            ticking = true;
            window.requestAnimationFrame(render);
        }

        function measure() {
            if (!desktopMedia.matches) {
                distance = 0;
                spacer.style.height = '';
                content.style.transform = '';
                return;
            }

            content.style.transform = '';
            distance = Math.max(0, content.scrollWidth - wrapper.clientWidth);
            spacer.style.height = distance + 'px';
            start = startMarker.getBoundingClientRect().top + window.pageYOffset;
            requestRender();
        }

        window.addEventListener('scroll', requestRender, { passive: true });
        window.addEventListener('resize', measure);

        if (typeof desktopMedia.addEventListener === 'function') {
            desktopMedia.addEventListener('change', measure);
        } else {
            desktopMedia.addListener(measure);
        }

        Array.prototype.forEach.call(content.querySelectorAll('img'), function (image) {
            if (!image.complete) {
                image.addEventListener('load', measure, { once: true });
            }
        });

        measure();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDevSticky);
    } else {
        initDevSticky();
    }
})();
