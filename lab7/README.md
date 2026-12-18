# Практична робота №7: Експерименти з підвищеним навантаженням — оптимізація серверних скриптів
 
**Варіант 16:** Дошка оголошень.
 
## Завдання варіанта
- **Навантаження:** списковий ендпоінт `resource=listings`.
- **Індекс:** стовпець `category`.
- **N+1:** для кожного оголошення окремий запит найдешевшого оголошення в тій самій категорії замість одного запиту з `MIN(price)` за `category`.
- **Кеш:** `cheapest()` — найдешевше оголошення.
 
## Структура
```
lab7/
├── classes/
│   ├── CountingPDO.php
│   ├── CountingStatement.php
│   ├── FileCache.php
│   ├── ListingRepository.php
│   └── QueryCounter.php
├── lib/
│   ├── functions.php
│   └── handlers.php
├── requests/
│   └── create-cheap.json
├── sql/
│   ├── schema.sql
│   ├── explain.sql
│   └── add_index.sql
├── api_before.php
├── api.php
├── db.php
└── README.md
```
 
- `api_before.php` — списковий ендпоінт «як є»: для кожного з оголошень окремий SQL-запит найдешевшого оголошення його категорії (N+1), `cheapest()` без кешу.
- `api.php` — API з ПР №6 з оптимізованим списковим ендпоінтом: один запит `MIN(price) ... GROUP BY category` і кешований `cheapest()`.
- `classes/CountingPDO.php`, `classes/CountingStatement.php`, `classes/QueryCounter.php` — лічильник SQL-запитів: обгортка над PDO рахує кожен виклик `query()` і `execute()`.
- `classes/FileCache.php` — файловий кеш із TTL (`remember()`, `forget()`).
- `lib/functions.php` — профілювання: `microtime(true)` від початку запиту, `memory_get_peak_usage(true)` і кількість SQL-запитів передаються в заголовках відповіді `X-Execution-Time-Ms`, `X-Memory-Peak-MB`, `X-Query-Count` і пишуться в лог сервера через `error_log()`.
- `sql/schema.sql` — база `practicum7` з таблицею `listings` на 1000 оголошень без індексу на `category`.
- `sql/explain.sql` — `EXPLAIN` для запиту з фільтром за категорією.
- `sql/add_index.sql` — `CREATE INDEX idx_listings_category ON listings (category)`.
- `requests/create-cheap.json` — тіло POST-запиту для перевірки інвалідації кешу.
 
## Що змінено
 
| Крок | «До» (`api_before.php`) | «Після» (`api.php`) |
|---|---|---|
| Найдешевше в категорії для кожного оголошення | окремий `SELECT ... WHERE category = :category ORDER BY price LIMIT 1` у циклі — 1000 запитів | один `SELECT category, MIN(price) FROM listings GROUP BY category` + `PDO::FETCH_KEY_PAIR` |
| `cheapest()` | запит до БД при кожному виклику | файловий кеш, TTL 60 с; заголовок `X-Cache: HIT/MISS` |
| Індекс на `category` | немає, `EXPLAIN` → `type = ALL` | `idx_listings_category`, `EXPLAIN` → `type = ref` |
| Інвалідація кешу | — | після створення оголошення (`POST`) кеш `cheapest()` видаляється через `forget()` |
 
Відповідь обох ендпоінтів однакова: `count`, `cheapest` і масив `listings`, де кожне оголошення має поля `cheapest_in_category` та `is_cheapest_in_category`.
 
## Запуск і вимірювання
Команди для командного рядка Windows (cmd) з папки `lab7`.
 
1. Запустити **MySQL** у XAMPP Control Panel і створити базу на 1000 оголошень без індексу:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/schema.sql"
   ```
2. Запустити сервер:
   ```
   php -S 127.0.0.1:8000
   ```
3. Виміряти «до»:
   ```
   curl -s -D - -o NUL "http://127.0.0.1:8000/api_before.php?resource=listings"
   C:\xampp\apache\bin\ab.exe -n 200 -c 20 "http://127.0.0.1:8000/api_before.php?resource=listings"
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/explain.sql"
   ```
4. Додати індекс і повторити `EXPLAIN`:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/add_index.sql"
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/explain.sql"
   ```
5. Виміряти «після»:
   ```
   curl -s -D - -o NUL "http://127.0.0.1:8000/api.php?resource=listings"
   curl -s -D - -o NUL "http://127.0.0.1:8000/api.php?resource=listings"
   C:\xampp\apache\bin\ab.exe -n 200 -c 20 "http://127.0.0.1:8000/api.php?resource=listings"
   ```
6. Перевірити інвалідацію кешу:
   ```
   curl -i -X POST -H "Content-Type: application/json" --data-binary "@requests/create-cheap.json" "http://127.0.0.1:8000/api.php?resource=listings"
   curl -s -D - -o NUL "http://127.0.0.1:8000/api.php?resource=listings"
   ```
 
## Результати вимірювань
 
**Рис. 1. Профілювання до оптимізації (`api_before.php`): час виконання, пікова памʼять і 1002 SQL-запити на один HTTP-запит (проблема N+1)**
 
<img width="1919" height="345" alt="image" src="https://github.com/user-attachments/assets/aa958332-13e3-4495-84a6-f26ab63c29ea" />

<br><br>
 
**Рис. 2. Навантажувальне тестування до оптимізації: `ab -n 200 -c 20`**
 
<img width="1919" height="1003" alt="Знімок екрана 2026-12-18 055415" src="https://github.com/user-attachments/assets/47a6bba5-5c40-4a2d-9c2a-745a4cbbaf4f" />
<br><br>
 
**Рис. 3. `EXPLAIN` до створення індексу: повне сканування таблиці (`type = ALL`, `rows = 1000`)**
 
<img width="1350" height="290" alt="Знімок екрана 2026-12-18 055529" src="https://github.com/user-attachments/assets/5b24bc9c-3cc0-4bbf-8c35-1187b8f1153e" />
<br><br>
 
**Рис. 4. Створення індексу `idx_listings_category` і `EXPLAIN` після нього: пошук за індексом (`type = ref`, `rows = 20`)**
 
<img width="1629" height="449" alt="Знімок екрана 2026-12-18 055616" src="https://github.com/user-attachments/assets/510afb61-3166-4505-be87-4143e4768735" />
<br><br>
 
**Рис. 5. Профілювання після оптимізації (`api.php`): 3 SQL-запити без кешу (`MISS`) і 2 — з кешем `cheapest()` (`HIT`)**
 
<img width="1629" height="705" alt="Знімок екрана 2026-12-18 055704" src="https://github.com/user-attachments/assets/38f685d1-12e4-4201-a907-a706e8eb615f" />
<br><br>
 
**Рис. 6. Навантажувальне тестування після оптимізації: `ab -n 200 -c 20`**

<img width="1629" height="780" alt="Знімок екрана 2026-12-18 055832" src="https://github.com/user-attachments/assets/8c05a2a8-987c-4cd5-8bf3-ea891dc69cff" />
<br><br>
 
**Рис. 7. Інвалідація кешу: після додавання оголошення наступний запит знову отримує `X-Cache: MISS`**
 
<img width="1629" height="504" alt="Знімок екрана 2026-12-18 055840" src="https://github.com/user-attachments/assets/33958203-3ff9-42ba-a7cf-bba36b128a43" />
<br><br>
 
**Рис. 8. Нове найдешевше оголошення одразу зʼявляється у відповіді API**
 
<img width="1919" height="786" alt="Знімок екрана 2026-12-18 060140" src="https://github.com/user-attachments/assets/2ac13f08-276f-4ca4-a2a2-280ce910d937" />
<br><br>
 
## Звіт «до / після»
 
Вимірювання на 1000 оголошеннях, PHP 8.0.30 (вбудований сервер), MariaDB з XAMPP, `ab -n 200 -c 20`.
 
| Показник | До (`api_before.php`) | Після (`api.php`) | Зміна |
|---|---|---|---|
| Час виконання одного запиту (`X-Execution-Time-Ms`) | 839,72 мс | 11,30 мс (`MISS`) / 8,90 мс (`HIT`) | ≈ у 74 рази швидше |
| Пікова памʼять (`X-Memory-Peak-MB`) | 2,00 МБ (під навантаженням — 4,00 МБ) | 4,00 МБ | без суттєвих змін |
| SQL-запитів на один HTTP-запит (`X-Query-Count`) | 1002 | 3 (`MISS`) / 2 (`HIT`) | ≈ у 330 разів менше |
| Requests per second | 1,23 | 59,12 | ≈ у 48 разів більше |
| Time per request (mean) | 16 234,05 мс | 338,29 мс | ≈ у 48 разів менше |
| Time per request (mean, across all concurrent requests) | 811,70 мс | 16,92 мс | ≈ у 48 разів менше |
| Загальний час тесту (`Time taken for tests`) | 162,34 с | 3,38 с | ≈ у 48 разів менше |
| Failed requests | 0 | 0 | — |
| `EXPLAIN` для `category = 'Книги'` | `type = ALL`, `key = NULL`, `rows = 1000` | `type = ref`, `key = idx_listings_category`, `rows = 20` | переглядається в 50 разів менше рядків |
 
Причина різниці: у базовій версії для кожного з 1000 оголошень виконувався окремий SQL-запит найдешевшого оголошення його категорії, а після оптимізації ендпоінт робить один агрегатний запит `MIN(price) ... GROUP BY category` і бере `cheapest()` з кешу, тому кількість звернень до бази на один HTTP-запит зменшилася з 1002 до 2–3, і кожен запит обробляється в десятки разів швидше.
 
Пікова памʼять майже не змінилася, бо обидві версії тримають у памʼяті той самий список із 1000 оголошень. `memory_get_peak_usage(true)` рахує памʼять блоками по 2 МБ, які PHP виділяє в системи, тому значення 2,00 і 4,00 МБ відрізняються на один такий блок, а не на реальний обсяг даних.
 
## Висновки
Під час роботи я виміряла продуктивність спискового ендпоінта через `microtime(true)`, `memory_get_peak_usage(true)` і лічильник SQL-запитів, а навантаження перевірила засобом Apache Bench (`ab -n 200 -c 20`). Лічильник показав проблему N+1: на один HTTP-запит виконувалося 1002 SQL-запити, бо найдешевше оголошення категорії шукалося окремим запитом для кожного рядка. Заміна циклу одним агрегатним запитом `GROUP BY` з `MIN(price)` і кешування `cheapest()` зменшили кількість запитів до 3 без кешу і до 2 з кешем, час обробки одного запиту — з 839,72 до 11,30 мс, а пропускна здатність зросла з 1,23 до 59,12 запиту на секунду без жодного невдалого запиту. Індекс на `category` змінив план запиту з повного сканування таблиці (`ALL`, 1000 рядків) на пошук за індексом (`ref`, 20 рядків). Кеш має TTL 60 секунд і явно інвалідується після додавання оголошення, тому нове найдешевше оголошення зʼявляється у відповіді одразу.
 
