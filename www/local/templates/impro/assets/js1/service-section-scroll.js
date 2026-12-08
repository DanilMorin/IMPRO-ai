(function () {
    'use strict';

    function initServiceScroll() {
        var wrapper = document.querySelector('#block-2 .dev-content-wrapper');
        var pinned = document.getElementById('pinned');
        var animated = document.getElementById('animated');

        if (!wrapper || !pinned || !animated || !window.ScrollMagic || !window.gsap) {
            return;
        }

        var controller = new window.ScrollMagic.Controller();
        var scene = null;
        var isDesktop = false;
        var wheelHandler = null;

        function createScene() {
            var distance = (animated.offsetWidth || 0) - window.innerWidth;
            if (distance <= 0) {
                return null;
            }

            var animation = window.gsap.to(animated, {
                x: -distance,
                ease: 'power1.out',
                duration: 1,
            });

            return new window.ScrollMagic.Scene({
                triggerElement: pinned,
                duration: distance,
                triggerHook: 0,
            })
                .setPin(pinned)
                .setTween(animation)
                .addTo(controller);
        }

        function destroyScene() {
            if (scene) {
                scene.destroy(true);
                scene = null;
            }
            window.gsap.set(animated, { x: 0 });
            pinned.style.position = '';
            pinned.style.top = '';
            pinned.style.left = '';
            pinned.style.width = '';
            pinned.style.zIndex = '';
        }

        function enableMobileScroll() {
            if (!wheelHandler) {
                wheelHandler = function (event) {
                    event.preventDefault();
                    wrapper.scrollLeft += event.deltaY;
                };
                wrapper.addEventListener('wheel', wheelHandler, { passive: false });
            }
            window.gsap.set(animated, { x: 0 });
        }

        function disableMobileScroll() {
            if (wheelHandler) {
                wrapper.removeEventListener('wheel', wheelHandler);
                wheelHandler = null;
            }
            wrapper.scrollLeft = 0;
        }

        function updateState() {
            var desktop = window.innerWidth > 870;

            if (desktop) {
                disableMobileScroll();
                destroyScene();
                scene = createScene();
                isDesktop = true;
                return;
            }

            if (isDesktop) {
                destroyScene();
                isDesktop = false;
            }
            enableMobileScroll();
        }

        var resizeTimer;
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(updateState, 100);
        });

        updateState();
    }

    if (document.readyState === 'complete') {
        initServiceScroll();
    } else {
        window.addEventListener('load', initServiceScroll, { once: true });
    }
})();
