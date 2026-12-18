# Практична робота №6: Розробка власного прикладного програмного інтерфейсу (API)

**Варіант 16:** Дошка оголошень.

## Завдання варіанта
- **Ресурс:** `resource=listings` (`id, title, price, category`).
- **GET:** без `id` — список; з `id` — один запис або `404`.
- **POST:** без `action` — створення (обовʼязкові поля перевіряються, `400` при відсутності); з `action=stats` — найдешевше оголошення в указаній категорії.

Повний контракт API з прикладами запитів і відповідей описано у файлі [API.md](API.md).

## Структура
```
lab6/
├── classes/
│   └── ListingRepository.php
├── lib/
│   ├── functions.php
│   └── handlers.php
├── requests/
│   ├── create.json
│   ├── create-missing.json
│   ├── create-invalid.json
│   ├── broken.json
│   ├── stats.json
│   ├── stats-empty.json
│   └── stats-missing.json
├── api.php
├── db.php
├── API.md
└── README.md
```

- `api.php` — єдина точка входу: `header('Content-Type: application/json')` на початку, читання `REQUEST_METHOD`, `resource`, `id`, `action`, маршрутизація через `match (true)`, коди `404`/`405`/`400`/`500`.
- `lib/handlers.php` — обробники маршрутів: `listListings()`, `getListing()`, `createListing()`, `listingStats()`.
- `lib/functions.php` — узгоджений формат відповіді (`sendSuccess()`, `sendError()`), читання тіла запиту (JSON через `php://input` або `$_POST`), перевірка обовʼязкових полів.
- `classes/ListingRepository.php` — підготовлені SQL-запити: `findAll()`, `findById()`, `addListing()`, `cheapestInCategory()`, `countInCategory()`.
- `db.php` — підключення до бази `practicum4` з ПР №4.
- `requests/` — JSON-тіла запитів для ручної перевірки через `curl`.

## Запуск
1. У XAMPP Control Panel запустити **MySQL**.
2. Відновити початкові дані бази з ПР №4:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source ../lab4/schema.sql"
   ```
3. Запустити сервер у папці `lab6`:
   ```bash
   cd lab6
   php -S localhost:8000
   ```

## Перевірка
У Windows замість `curl` використовується `curl.exe`, тому що в PowerShell `curl` — це інша команда. Для коректного відображення кирилиці в консолі спершу виконати `chcp 65001`.

| № | Запит | Очікуваний код |
|---|---|---|
| 1 | `curl.exe -i "http://localhost:8000/api.php?resource=listings"` | `200` |
| 2 | `curl.exe -i "http://localhost:8000/api.php?resource=listings&id=2"` | `200` |
| 3 | `curl.exe -i "http://localhost:8000/api.php?resource=listings&id=999"` | `404` |
| 4 | `curl.exe -i "http://localhost:8000/api.php?resource=books"` | `404` |
| 5 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/create.json" "http://localhost:8000/api.php?resource=listings"` | `201` |
| 6 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/create-missing.json" "http://localhost:8000/api.php?resource=listings"` | `400` |
| 7 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/create-invalid.json" "http://localhost:8000/api.php?resource=listings"` | `400` |
| 8 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/stats.json" "http://localhost:8000/api.php?resource=listings&action=stats"` | `200` |
| 9 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/stats-empty.json" "http://localhost:8000/api.php?resource=listings&action=stats"` | `404` |
| 10 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/stats-missing.json" "http://localhost:8000/api.php?resource=listings&action=stats"` | `400` |
| 11 | `curl.exe -i -X DELETE "http://localhost:8000/api.php?resource=listings&id=1"` | `405` |
| 12 | `curl.exe -i -X POST -H "Content-Type: application/json" --data-binary "@requests/broken.json" "http://localhost:8000/api.php?resource=listings"` | `400` |


## Результати перевірки

**Рис. 1. GET `api.php?resource=listings`: список оголошень у форматі `{"success": true, "data": [...]}`**

<img width="1919" height="914" alt="image" src="https://github.com/user-attachments/assets/9c016e9f-7a4a-4833-8275-85c6cc42401f" />
<br><br>

**Рис. 2. GET з `id`: існуючий запис — `200 OK`, неіснуючий — `404 Not Found`**

<img width="1350" height="791" alt="image" src="https://github.com/user-attachments/assets/1decc11b-cc09-4530-b0ae-bf2644295868" />
<br><br>

**Рис. 3. Невідомий ресурс — `404 Not Found`, некоректний `id` — `400 Bad Request`**

<img width="1350" height="791" alt="image" src="https://github.com/user-attachments/assets/eaf80571-ad93-4931-bfe1-15a77be8366f" />
<br><br>

**Рис. 4. POST: створення оголошення — `201 Created` і заголовок `Location`**

<img width="1350" height="560" alt="image" src="https://github.com/user-attachments/assets/b5c4086b-33e2-4745-b897-e5a6bdbc338a" />
<br><br>

**Рис. 5. POST: відсутні обовʼязкові поля та некоректні значення — `400 Bad Request` з переліком полів**

<img width="1350" height="912" alt="image" src="https://github.com/user-attachments/assets/a6590b66-8091-423d-898a-be6fb56b7958" />
<br><br>

**Рис. 6. Доменна дія `action=stats`: найдешевше оголошення в категорії (`200`), порожня категорія (`404`), не вказана категорія (`400`)**

<img width="1350" height="912" alt="image" src="https://github.com/user-attachments/assets/c47284ea-413c-4eab-a2b2-b70561efa9f6" />
<br><br>
<img width="1350" height="466" alt="image" src="https://github.com/user-attachments/assets/7eb5f383-f02e-47be-a622-ecd6fb5b2111" />
<br><br>
**Рис. 7. Непідтримуваний метод DELETE — `405 Method Not Allowed` із заголовком `Allow`; некоректний JSON — `400 Bad Request`**

<img width="1350" height="732" alt="image" src="https://github.com/user-attachments/assets/b05fcd1c-0a42-4127-b2ea-81121f93caa8" />
<br><br>


## Висновки
Під час роботи я спроєктувала і реалізувала API для дошки оголошень без фреймворків. Усі запити проходять через єдину точку входу `api.php`, яка обирає обробник за комбінацією HTTP-методу і параметрів `resource`, `id` та `action`. Кожна відповідь має однакову структуру (`success` + `data` або `error`), тому клієнт завжди знає, де шукати результат і опис помилки. Коди статусу відповідають ситуації: `200` для читання, `201` для створення, `400` для некоректних даних із переліком полів, `404` для неіснуючого ресурсу чи запису, `405` для непідтримуваного методу із заголовком `Allow`. Контракт задокументовано в `API.md`, тому API може використовувати будь-який клієнт, а не лише власний фронтенд.
