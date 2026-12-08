// Автоподгрузка статей блога: при прокрутке к ссылке «Показать ещё» (или по клику на неё) загружается
// следующая страница списка с теми же тегами, её карточки добавляются в конец. Без JS ссылка работает как обычный переход.
// Подключается шаблоном bitrix:news.list «blog» (components/bitrix/news/blog/bitrix/news.list/.default/template.php).
(function () {
  function initBlogMore() {
    var list = document.querySelector('[data-blog-list]');
    var link = document.querySelector('[data-blog-more]');
    if (!list || !link || typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') return;

    var loading = false;
    var failed = false;
    var finished = false;
    var frame = 0;

    function finish() {
      finished = true;
      var wrapper = link.closest('.blogs__more') || link;
      wrapper.parentNode.removeChild(wrapper);
    }

    // Подгрузка, когда ссылка ближе 600px к низу экрана или уже выше него (быстрая прокрутка, клавиша End)
    function check() {
      frame = 0;
      if (loading || failed || finished) return;
      if (link.getBoundingClientRect().top < window.innerHeight + 600) load();
    }

    function schedule() {
      if (!frame) frame = window.requestAnimationFrame(check);
    }

    function load() {
      if (loading || failed) return;
      loading = true;
      link.classList.add('is-loading');
      link.setAttribute('aria-busy', 'true');

      window.fetch(link.href, {credentials: 'same-origin'})
        .then(function (response) {
          if (!response.ok) throw new Error('HTTP ' + response.status);
          return response.text();
        })
        .then(function (html) {
          var page = new window.DOMParser().parseFromString(html, 'text/html');
          var items = page.querySelectorAll('[data-blog-list] > .cases-item');
          var next = page.querySelector('[data-blog-more]');
          Array.prototype.forEach.call(items, function (item) {
            list.appendChild(document.importNode(item, true));
          });
          if (!items.length || !next) {
            finish();
            return;
          }
          link.setAttribute('href', next.getAttribute('href'));
        })
        .catch(function () {
          // Ошибка загрузки: автоподгрузка отключается, ссылка ведёт на следующую страницу обычным переходом
          failed = true;
        })
        .then(function () {
          loading = false;
          link.classList.remove('is-loading');
          link.removeAttribute('aria-busy');
          // Ссылка могла остаться в зоне подгрузки (высокий экран): проверка положения сразу после добавления карточек
          schedule();
        });
    }

    link.addEventListener('click', function (event) {
      if (failed) return;
      event.preventDefault();
      load();
    });

    window.addEventListener('scroll', schedule, {passive: true});
    window.addEventListener('resize', schedule);
    schedule();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBlogMore);
  } else {
    initBlogMore();
  }
})();
