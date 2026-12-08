# IMPRO

Сайт на 1С-Битрикс и модуль чата IMPRO. Код сайта находится в `www/`, окружение PHP 8.2, nginx и MySQL — в `docker/`.

## Запуск в Docker на Windows

1. Установите Docker Desktop и откройте PowerShell в корне клона. Получите у команды лицензированное ядро Битрикса и SQL-дамп для разработки, очищенный от персональных данных и секретов. Поместите каталог ядра в `www/bitrix/`, дамп — в `local-data/database.sql`. Если нужны изображения и файлы из базы, отдельно добавьте разрешённые материалы в `www/upload/`.
2. Подготовьте локальные настройки и запустите окружение. Скрипт создаёт файлы окружения из шаблонов, генерирует пароли и сертификат для localhost. Существующие настройки он сохраняет.

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\docker\setup-local.ps1
   Copy-Item .\config\bitrix.settings.php_example .\www\bitrix\.settings.php
   Copy-Item .\config\bitrix.dbconn.php_example .\www\bitrix\php_interface\dbconn.php
   cd docker
   docker compose up -d
   docker compose exec -T php composer install --working-dir=/opt/www
   ```

   Используйте команды `Copy-Item` для нового клона. Если поставщик ядра передал готовые локальные настройки Битрикса, сохраните их и укажите в них хост `mysql`, базу `bitrix_38`, пользователя `root` и пароль из `docker/.env_mysql`.

3. Импортируйте дамп в пустую локальную БД. Выполните из папки `docker/`, когда MySQL запустится.

   ```powershell
   docker compose cp ../local-data/database.sql mysql:/improbit-dev.sql
   docker compose exec -T -u root mysql sh -c 'export MYSQL_PWD=$MYSQL_ROOT_PASSWORD; mysql -h127.0.0.1 -uroot bitrix_38 < /improbit-dev.sql; result=$?; rm -f /improbit-dev.sql; exit $result'
   ```

4. Откройте [сайт](http://127.0.0.1:8588/) или [админку](http://127.0.0.1:8588/bitrix/admin/). Файлы в `www/` можно редактировать из IDE. Для Open Server укажите `www/` как корень сайта и PHP 8.2, установите зависимости Composer, импортируйте тот же дамп и задайте свои реквизиты локальной БД в настройках Битрикса.

## ИИ-помощник

- **Модуль** — [`www/local/modules/impro.aiassistant/`](www/local/modules/impro.aiassistant/). Установите «Помощник IMPRO» в **Настройки → Настройки продукта → Модули**, если его ещё нет в локальной базе. Установка создаёт таблицу учёта токенов.
- **Подключение** — [клиент DeepSeek](www/local/modules/impro.aiassistant/src/Assistant.php) вызывает Yandex AI Studio через PHP. [Виджет](www/local/modules/impro.aiassistant/widget.php) подключается в подвале шаблона и отправляет сообщения в [AJAX-обработчик](www/ajax/impro-ai.php).
- **Режимы** — в локальном `.env_ai` режим `demo` даёт тестовые ответы. Для реальных запросов задайте `IMPRO_AI_MODE=live`, `YANDEX_API_KEY` и `YANDEX_FOLDER_ID`, затем выполните `docker compose up -d --no-deps php` из `docker/`. В режиме `live` виджет доступен администраторам сайта. В Open Server эти переменные задаются в окружении PHP.
- **Учёт** — в чате видны входящие и исходящие токены за запрос и общий расход. Повтор того же вопроса тем же администратором в течение часа возвращает завершённый ответ из кеша без новых токенов. Месячный лимит в рублях пока не реализован.

В Git входят исходники, Docker-конфигурация и шаблоны с суффиксом `_example`. Рабочие `.env*`, ключи, настройки Битрикса, ядро, загрузки, дампы, задачи и файлы Codex хранятся локально.

Фотографии команды и именные портреты из кейсов добавляйте отдельно, если они нужны в локальной копии. Для отправки отзывов задайте `IMPRO_REVIEW_EMAIL`, для карты в контактах — `IMPRO_MAPS_PUBLIC_KEY` в локальном `docker/.env_php`. После изменения настроек пересоздайте PHP-контейнер.

Для обновлений работайте в том же клоне. Получайте изменения через `git pull --ff-only`, проверяйте свои правки через `git status` и добавляйте в коммит нужные файлы. Если изменился `www/composer.lock`, повторите `composer install`. Если поменялись шаблоны окружения, перенесите в свои локальные конфиги только новые параметры.
