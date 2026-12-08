(function () {
    'use strict';

    var section = document.querySelector('.stages');
    var decoration = section && section.querySelector('.stages-dec');

    if (!decoration) {
        return;
    }

    if (decoration.dataset.stagesScrollInitialized === 'true') {
        return;
    }

    decoration.dataset.stagesScrollInitialized = 'true';

    decoration.style.animation = 'none';
    decoration.style.webkitAnimation = 'none';

    var frameRequested = false;

    function updateDecoration() {
        frameRequested = false;

        var bounds = section.getBoundingClientRect();
        var distance = Math.max(0, section.offsetHeight - 400);
        var progress = distance > 0
            ? Math.max(0, Math.min(1, -bounds.top / distance))
            : 0;

        decoration.style.transform = 'translate3d(0, ' + (distance * progress) + 'px, 0) rotate(' + (720 * progress) + 'deg) scale(' + (1 - 0.6 * progress) + ')';
        decoration.style.opacity = String(1 - progress);
    }

    function requestUpdate() {
        if (frameRequested) {
            return;
        }

        frameRequested = true;
        window.requestAnimationFrame(updateDecoration);
    }

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate);
    requestUpdate();
})();
