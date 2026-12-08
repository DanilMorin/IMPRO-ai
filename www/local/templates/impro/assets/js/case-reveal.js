// Анимация появления блоков кейса: модуль case-reveal из D:/programming/impro-dev/dist/assets/js/app.js без изменений логики.
// Подключается только шаблоном кейса для секции .case-custom[data-case-page].
(function () {

function _toConsumableArray(arr) { return _arrayWithoutHoles(arr) || _iterableToArray(arr) || _unsupportedIterableToArray(arr) || _nonIterableSpread(); }

function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }

function _unsupportedIterableToArray(o, minLen) { if (!o) return; if (typeof o === "string") return _arrayLikeToArray(o, minLen); var n = Object.prototype.toString.call(o).slice(8, -1); if (n === "Object" && o.constructor) n = o.constructor.name; if (n === "Map" || n === "Set") return Array.from(o); if (n === "Arguments" || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(n)) return _arrayLikeToArray(o, minLen); }

function _iterableToArray(iter) { if (typeof Symbol !== "undefined" && iter[Symbol.iterator] != null || iter["@@iterator"] != null) return Array.from(iter); }

function _arrayWithoutHoles(arr) { if (Array.isArray(arr)) return _arrayLikeToArray(arr); }

function _arrayLikeToArray(arr, len) { if (len == null || len > arr.length) len = arr.length; for (var i = 0, arr2 = new Array(len); i < len; i++) { arr2[i] = arr[i]; } return arr2; }

function initCaseReveal() {
  var page = document.querySelector('[data-case-page]');
  if (!page || typeof window.IntersectionObserver !== 'function' || !window.matchMedia) return;
  var motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (motionPreference.matches) return;
  var manualTarget = '[data-mr8-reveal]';
  var textTarget = 'h1, h2, h3, h4, h5, h6, p, blockquote, figcaption';
  var stateAttribute = 'data-case-reveal';
  var pending = new Set(_toConsumableArray(page.querySelectorAll(manualTarget + ', ' + textTarget + ', img')).filter(function (element) {
    if (element.closest('[aria-hidden="true"], .wow')) return false;
    if (element.parentElement.closest(manualTarget)) return false;

    if (!element.matches(manualTarget)) {
      if (element.parentElement.closest(textTarget) || element.querySelector(manualTarget)) return false;
    }

    var bounds = element.getBoundingClientRect();
    if (bounds.top < window.innerHeight || bounds.width <= 1 || bounds.height <= 1) return false;
    if (element.matches('img:not(' + manualTarget + ')') && Math.min(bounds.width, bounds.height) < 64) return false;
    var style = window.getComputedStyle(element);
    return style.visibility === 'visible' && style.opacity === '1' && style.animationName === 'none';
  }));
  if (!pending.size) return;

  var stop = function stop() {
    observer.disconnect();
    pending.forEach(function (element) {
      return element.removeAttribute(stateAttribute);
    });
    pending.clear();

    if (motionPreference.removeEventListener) {
      motionPreference.removeEventListener('change', onMotionChange);
    }
  };

  var onMotionChange = function onMotionChange(event) {
    if (event.matches) stop();
  };

  var clearAnimation = function clearAnimation(event) {
    if (event.animationName === 'case-reveal') event.target.removeAttribute(stateAttribute);
  };

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      entry.target.setAttribute(stateAttribute, 'visible');
      observer.unobserve(entry.target);
      pending["delete"](entry.target);
    });
    if (!pending.size) stop();
  }, {
    threshold: 0,
    rootMargin: '0px 0px 96px 0px'
  });
  page.addEventListener('animationend', clearAnimation);
  page.addEventListener('animationcancel', clearAnimation);
  pending.forEach(function (element) {
    element.setAttribute(stateAttribute, 'pending');
    observer.observe(element);
  });

  if (motionPreference.addEventListener) {
    motionPreference.addEventListener('change', onMotionChange);
  }
}

initCaseReveal();
})();
