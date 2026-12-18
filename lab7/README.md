# Практична робота №7
 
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
 
 