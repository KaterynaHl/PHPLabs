# Практична робота №4: Взаємодія вебзастосунку з базою даних (PDO/MySQL)

**Варіант 16:** Дошка оголошень.

## Завдання варіанта
- **Таблиця:** `listings` (id, title, price, category).
- **Вибірка:** `findByCategory($category)` — `SELECT * FROM listings WHERE category = :category`; `cheapest()` — `SELECT * FROM listings ORDER BY price ASC LIMIT 1`.
- **Зміна даних:** `addListing()` — INSERT; `updateListing($id, ...)` — `UPDATE ... SET price = :price WHERE id = :id`; `deleteListing($id)` — `DELETE FROM listings WHERE id = :id`.

## Структура
```
lab4/
├── classes/
│   └── ListingRepository.php
├── lib/
│   └── functions.php
├── partials/
│   └── listing_form.php
├── schema.sql
├── db.php
├── index.php
├── add.php
├── edit.php
├── delete.php
├── script.js
├── style.css
└── README.md
```

- `schema.sql` — створення бази `practicum4`, таблиці `listings` і тестових записів.
- `db.php` — підключення через PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`), повертає обʼєкт `$pdo`.
- `classes/ListingRepository.php` — усі SQL-запити: `findAll()`, `findById()`, `findByCategory()`, `cheapest()`, `addListing()`, `updateListing()`, `deleteListing()`.
- `lib/functions.php` — список категорій, `e()`, `formatPrice()`, валідація форми, flash-повідомлення, `redirect()`.
- `partials/listing_form.php` — спільна форма для додавання й редагування.
- `index.php` — список оголошень (SELECT), фільтр за категорією, найдешевше оголошення, форма додавання.
- `add.php` — обробка форми і INSERT, після чого `header('Location: index.php')`.
- `edit.php` — форма з поточними значеннями (SELECT ... WHERE id = :id) і UPDATE.
- `delete.php` — DELETE через POST-запит, підтвердження через `confirm()` у `script.js`.

## Запуск
1. Запустити **MySQL** у XAMPP Control Panel.
2. Імпортувати базу:
   ```bash
   cd lab4
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source schema.sql"
   ```
   Або в phpMyAdmin: вкладка **Import** → файл `schema.sql` → **Import**.
3. Перевірити, що увімкнено `pdo_mysql`:
   ```bash
   php -m | findstr pdo
   ```
4. Запустити сервер і відкрити `http://localhost:8000`:
   ```bash
   php -S localhost:8000
   ```

## Перевірка
1. **SELECT:** на головній сторінці виводяться всі записи таблиці `listings`.
2. **INSERT:** нове оголошення через форму зʼявляється в таблиці з новим ID.
3. **UPDATE:** «Редагувати» відкриває форму з поточними значеннями; після збереження дані в таблиці змінюються.
4. **DELETE:** «Видалити» питає підтвердження і прибирає запис.
5. **Захист від SQL-інʼєкцій:**
   - назва `' OR '1'='1` зберігається і виводиться як звичайний текст;
   - запит `index.php?category=' OR '1'='1` повертає 0 оголошень, а не всю таблицю.
## Результати перевірки

**Рис. 1. Структура таблиці `listings`: первинний ключ `id` з AUTO_INCREMENT і стовпці варіанта**

<img width="1919" height="941" alt="image" src="https://github.com/user-attachments/assets/573a8334-ba37-4ee9-b363-9a9a74687eab" />
<br><br>

**Рис. 2. SELECT: виведення всіх оголошень з бази даних і найдешевше оголошення (`cheapest()`)**

<img width="1919" height="927" alt="image" src="https://github.com/user-attachments/assets/77c21480-3798-45e8-b837-9d649e5a06dd" />
<br><br>

**Рис. 3. Вибірка за категорією «Книги» (`findByCategory()`)**

<img width="1919" height="939" alt="image" src="https://github.com/user-attachments/assets/59537e96-c9e0-4a10-a15a-0d1f9fd6a23e" />
<br><br>

**Рис. 4. INSERT: додавання нового оголошення через форму**

<img width="1916" height="937" alt="image" src="https://github.com/user-attachments/assets/9f375645-39b6-440c-8e9f-42f3515f0c1b" />
<br><br>

**Рис. 5. UPDATE: форма редагування з поточними значеннями та результат збереження**

<img width="1913" height="928" alt="image" src="https://github.com/user-attachments/assets/f1301c92-e46a-470b-a5cd-4b21a30fa938" />
<br><br>
<img width="1903" height="931" alt="image" src="https://github.com/user-attachments/assets/d3a75e66-724a-48b4-8402-d58f7c43213a" />
<br><br>

**Рис. 6. DELETE: підтвердження через `confirm()` і результат видалення**

<img width="1919" height="932" alt="image" src="https://github.com/user-attachments/assets/94dde5bf-3cf4-4243-8331-13bc7cbbc692" />
<br><br>
<img width="1919" height="939" alt="image" src="https://github.com/user-attachments/assets/3127eed9-c8a5-4004-b97a-c40e639444a0" />
<br><br>

**Рис. 7. Захист від SQL-інʼєкцій: рядок `' OR '1'='1` збережено як звичайний текст, а фільтр `?category=' OR '1'='1` повертає 0 записів**

<img width="1915" height="927" alt="image" src="https://github.com/user-attachments/assets/3c784891-84c1-47eb-96af-0fcc1651f195" />
<br><br>
<img width="1919" height="942" alt="image" src="https://github.com/user-attachments/assets/340f0073-d359-4d48-bf40-3555ee67a688" />
<br><br>


## Висновки
Під час роботи я підключила PHP-застосунок до бази даних MySQL через PDO і створила таблицю `listings` для свого варіанта. Усі чотири CRUD-операції виконуються через підготовлені запити з іменованими плейсхолдерами, тому дані користувача передаються в СУБД окремо від тексту SQL і не можуть змінити структуру запиту. Це підтвердила перевірка з рядком `' OR '1'='1`. Опція `ERRMODE_EXCEPTION` перетворює помилки SQL на винятки, а `FETCH_ASSOC` повертає рядки як асоціативні масиви. Запити до бази зібрано в окремому класі `ListingRepository`, тому їх можна використати в наступних роботах.
