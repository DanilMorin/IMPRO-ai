(function () {
    function initArticle() {
        var article = document.querySelector('.blog-article');
        if (!article) return;

        var list = article.querySelector('.blog-article__related-list');
        if (list) {
            var previous = article.querySelector('.blog__left');
            var next = article.querySelector('.blog__right');
            function updateButtons() {
                previous.disabled = list.scrollLeft <= 1;
                next.disabled = list.scrollLeft + list.clientWidth >= list.scrollWidth - 1;
            }
            function scrollArticles(direction) {
                list.scrollBy({
                    left: direction * (list.firstElementChild.getBoundingClientRect().width + 16),
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
                });
            }
            previous.addEventListener('click', function () { scrollArticles(-1); });
            next.addEventListener('click', function () { scrollArticles(1); });
            list.addEventListener('scroll', updateButtons, { passive: true });
            window.addEventListener('resize', updateButtons);
            updateButtons();
        }

        article.addEventListener('click', function (event) {
            var button = event.target.closest('[data-copy-url]');
            if (!button || !navigator.clipboard) return;
            event.preventDefault();
            navigator.clipboard.writeText(button.getAttribute('data-copy-url')).catch(function () {
                window.prompt('Скопируйте ссылку на статью', button.getAttribute('data-copy-url'));
            });
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initArticle);
    } else {
        initArticle();
    }
}());
