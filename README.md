# parser_flats

Парсер аренды квартир с [house.kg](https://www.house.kg/snyat-kvartiru). Laravel 13.

Раз в 15 минут забирает выдачу, пишет в SQLite и Excel, **новые** объявления шлёт в Telegram.

Фильтр по умолчанию:

- 2 комнаты и больше (`rooms=2,3,5,6,7` — на сайте нет value `4`: 4-комн. = `5`)
- 20 000–50 000 сом/мес. (нижняя граница отсекает посуточную)
- только собственник
- микрорайоны Бишкека: **КНУ**, **Филармония**, **Академия Наук**

После первого запуска цена, комнаты, площадь, районы и клиенты Telegram живут в базе и правятся из админки.

## Установка

PHP 8.3+, Composer, SQLite.

```bash
git clone git@github.com:psmoveMax/parser_flats.git
cd parser_flats
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

В `.env`:

```
ADMIN_PASSWORD=...
TELEGRAM_BOT_TOKEN=...
```

Токен бота и пароль админки в git не кладём.

## Парсер

```bash
php artisan listings:parse
php artisan listings:parse --seed          # первый запуск: в базу, без рассылки
php artisan listings:parse --no-telegram
php artisan listings:parse --no-details    # только список, без телефона
php artisan listings:parse --output=/tmp/today.xlsx
```

Excel: `storage/app/private/house_kg_rent.xlsx`.

В Telegram уходят только id, которых ещё не было (поле `notified_at`). Если объявление удалить из админки и оно снова появится в выдаче — придёт как новое.

Повторный прогон обновляет таблицу:

| Статус | Цвет | Смысл |
|--------|------|--------|
| `new` | зелёный | появилось в этой выгрузке |
| `active` | обычный | уже было, ещё на сайте |
| `closed` | красный | пропало из выдачи |

Телефон и полное описание берутся со страницы объявления.

## Админка

```bash
php artisan serve
```

Открыть http://127.0.0.1:8000, пароль из `ADMIN_PASSWORD`.

- **Мониторинг** — статус прогонов, кнопка «прогон сейчас»
- **Фильтр** — цена, комнаты, площадь. Уходит в query house.kg на следующем прогоне
- **Районы** — карта микрорайонов Бишкека (точки house.kg), клик включает в фильтр
- **Квартиры** — библиотека, поиск, удаление
- **Клиенты Telegram** — numeric chat id, человек должен написать боту `/start`
- **Логи** — хвост `storage/logs/cron.log`

## Крон

```
*/15 * * * * /path/to/parser_flats/run.sh
```

`run.sh` держит flock, чтобы прогоны не наложились. Либо Laravel scheduler:

```
* * * * * cd /path/to/parser_flats && php artisan schedule:run >> /dev/null 2>&1
```

Админку можно повесить через `deploy/parser-flats.service` (`php artisan serve` на порту 8765) или обычный nginx + php-fpm.

## Тесты

```bash
php artisan test
```

Фикстуры HTML лежат в `tests/fixtures/`.

## House.kg

Список серверно рендерится, JS не нужен. Пагинация `?page=N`, по 10 карточек. Цена «N сом/сутки» отсекается фильтром.
