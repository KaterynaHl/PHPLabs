# Практична робота №8: Безпека PHP-застосунків — пошук і усунення типових вразливостей

**Варіант 16:** Дошка оголошень.

## Завдання варіанта
- **SQL-інʼєкція:** параметр фільтра за категорією (`category`).
- **XSS:** поля `title` і опис оголошення (класичний вектор — `<img onerror=...>`).
- **CSRF:** форма публікації оголошення.
- **Незахищена дія:** видалення чужого оголошення без перевірки автора.

## Структура
```
lab8/
├── attack/
│   └── csrf-add.html
├── classes/
│   ├── ListingRepository.php
│   └── UserRepository.php
├── lib/
│   ├── functions.php
│   └── security.php
├── partials/
│   ├── footer.php
│   ├── header.php
│   ├── listing_form.php
│   └── status.php
├── sql/
│   └── schema.sql
├── add.php
├── api.php
├── bootstrap.php
├── db.php
├── delete.php
├── edit.php
├── index.php
├── login.php
├── logout.php
├── script.js
├── style.css
└── README.md
```

- `bootstrap.php` — спільний старт кожної сторінки: `display_errors = 0` і `log_errors = 1`, сесія з cookie `HttpOnly` та `SameSite=Lax`, заголовки `X-Content-Type-Options: nosniff` і `X-Frame-Options: DENY`, глобальний обробник винятків (деталі — у лог через `error_log()`, користувачу — загальне повідомлення).
- `lib/security.php` — CSRF-токен (`csrfToken()`, `csrfField()`, `verifyCsrf()` з `hash_equals()`), `requirePost()`, вхід і вихід (`signIn()` з `session_regenerate_id()`), `requireLogin()`, перевірка автора `requireOwner()`.
- `lib/functions.php` — `e()` (обгортка над `htmlspecialchars(..., ENT_QUOTES)`), серверна валідація форми, сторінки помилок.
- `classes/ListingRepository.php` — усі SQL-запити через `prepare()` / `execute()`; `UPDATE` і `DELETE` додатково обмежені умовою `AND user_id = :user_id`.
- `index.php`, `add.php`, `edit.php`, `delete.php` — CRUD з ПР №4, захищений CSRF-токеном, входом і перевіркою автора.
- `login.php`, `logout.php` — вхід за логіном і паролем (`password_verify()`), вихід лише через POST-форму з токеном.
- `api.php` — API з ПР №6: читання списку з фільтром `category`, одного оголошення та доменна дія `stats`; створення й зміна даних через API вимкнені (`405`), `stats` приймає лише JSON (`415` для звичайної форми).
- `sql/schema.sql` — база `practicum8`: таблиця `users` (паролі — `password_hash()`), таблиця `listings` з `user_id` (автор), `description` (опис) та індексами з ПР №7.
- `attack/csrf-add.html` — сторінка «зловмисника» для перевірки CSRF: автоматично надсилає форму публікації на `http://localhost:8000/add.php`.

Тестові облікові записи: `kateryna` / `kateryna123` (оголошення 1, 2, 5) і `olena` / `olena123` (оголошення 3, 4, 6).

## Аудит практикумів №1–7

| Перевірка | Де | Результат аудиту | Виправлення в ПР №8 |
|---|---|---|---|
| SQL-інʼєкція | ПР №4–7: усі запити з `$_GET` / `$_POST` | не знайдено: значення передаються через `prepare()` / `execute()`, у ПР №5 спецсимволи `LIKE` екрановано | залишено підготовлені запити, повторно перевірено payload |
| XSS | ПР №2, №4: вивід через `e()`; ПР №5: таблиця будується через `textContent` | не знайдено | `htmlspecialchars()` для нового поля опису, `nl2br(e(...))` для багаторядкового тексту |
| CSRF | ПР №4: `add.php`, `edit.php`, `delete.php` без токена; ПР №5–7: `POST` у API приймав звичайну форму (`application/x-www-form-urlencoded`) | **знайдено**: стороння сторінка створює оголошення | токен у сесії для всіх форм, `403` без токена або зі старим токеном; у API створення вимкнено, `stats` лише з JSON |
| Видалення чужого оголошення | ПР №4: `delete.php` видаляв будь-який запис за `id` | **знайдено**: немає поняття автора | таблиця `users`, вхід, `user_id` в оголошенні, `requireOwner()` і `AND user_id = :user_id` у SQL |
| Дія за GET-запитом | ПР №4: видалення через POST-форму з `confirm()` | не знайдено | залишено POST, додано CSRF-токен; `delete.php` за GET повертає `405` |
| Валідація на сервері | ПР №2, №4–7 | є: обовʼязкові поля, `price >= 0`, категорія зі списку | додано перевірку довжини опису |
| «Сирі» помилки | ПР №1–4: `display_errors = 1`; ПР №4: `db.php` показував текст `PDOException`; ПР №5–7: загальне повідомлення, але без запису в лог | **знайдено** | `display_errors = 0`, глобальний обробник винятків з `error_log()` і загальною сторінкою `500` |

## Звіт «до / після»

### 1. SQL-інʼєкція через фільтр за категорією — вразливості не виявлено

**Payload:** `index.php?category=' OR '1'='1` і `api.php?resource=listings&category=' OR '1'='1`

**Результат:** «Знайдено оголошень: 0» на сторінці та `"data": []` в API — рядок порівнюється з `category` як звичайний текст і не змінює структуру запиту.

```php
public function findByCategory(string $category): array
{
    $stmt = $this->pdo->prepare(self::SELECT_LISTING . ' WHERE l.category = :category ORDER BY l.id');
    $stmt->execute([':category' => $category]);

    return $stmt->fetchAll();
}
```

### 2. XSS у назві та описі оголошення — вразливості не виявлено

**Payload:** назва `<img src=x onerror=alert(1)>`, опис `<script>alert(document.cookie)</script>`

**Результат:** вікно `alert` не зʼявляється, обидва рядки показуються як текст; у коді сторінки вони перетворені на `&lt;img src=x onerror=alert(1)&gt;`. Додатково cookie сесії має прапорець `HttpOnly`, тому `document.cookie` її не бачить.

```php
<strong><?= e($listing['title']) ?></strong>
<?php if ($listing['description'] !== ''): ?>
    <p class="description"><?= nl2br(e($listing['description'])) ?></p>
<?php endif; ?>
```

### 3. CSRF у формі публікації — вразливість знайдено й усунено

**Payload:** сторінка `attack/csrf-add.html`, відкрита з іншого порту (`http://localhost:8001`), автоматично надсилає POST-форму на `http://localhost:8000/add.php`.

**До (ПР №4):** оголошення «CSRF-атака: оголошення без відома автора» зʼявляється в списку.

**Після (ПР №8):** `403 — Доступ заборонено`, «Недійсний CSRF-токен», запис у лог `CSRF: відхилено POST /add.php`. Старий токен (після виходу і повторного входу) також відхиляється з кодом `403`.

```php
function verifyCsrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $sent = $_POST['csrf_token'] ?? '';

    if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
        error_log(sprintf(
            'CSRF: відхилено %s %s з %s',
            $_SERVER['REQUEST_METHOD'],
            $_SERVER['REQUEST_URI'],
            $_SERVER['HTTP_REFERER'] ?? 'невідомого джерела'
        ));

        renderStatusPage(403, 'Доступ заборонено', 'Недійсний CSRF-токен. Оновіть сторінку і спробуйте ще раз.');
    }
}
```
Токен додається в кожну форму, що змінює дані (`add`, `edit`, `delete`, `login`, `logout`), через `<?= csrfField() ?>`, а після входу генерується заново.

### 4. Видалення чужого оголошення — вразливість знайдено й усунено

**Payload:** користувач `olena` в інструментах розробника змінює `value` прихованого поля `id` у своїй формі видалення на `1` (оголошення користувача `kateryna`) і натискає «Видалити».

**До (ПР №4):** будь-хто видаляв будь-яке оголошення за його `id`.

**Після (ПР №8):** `403 — Можна змінювати та видаляти лише власні оголошення`, запис у лог `Доступ: користувач olena намагався змінити чуже оголошення #1`. Кнопки «Редагувати» й «Видалити» показуються лише біля власних оголошень.

```php
function requireOwner(array $listing, array $user): void
{
    if ((int) $listing['user_id'] !== (int) $user['id']) {
        error_log(sprintf(
            'Доступ: користувач %s намагався змінити чуже оголошення #%d',
            $user['username'],
            $listing['id']
        ));

        renderStatusPage(403, 'Доступ заборонено', 'Можна змінювати та видаляти лише власні оголошення.');
    }
}
```
```php
$stmt = $this->pdo->prepare('DELETE FROM listings WHERE id = :id AND user_id = :user_id');
```

### 5. Обробка помилок — вразливість знайдено й усунено

**Перевірка:** зупинити MySQL у XAMPP і відкрити головну сторінку.

**До (ПР №4):** «Не вдалося підключитися до бази даних: SQLSTATE[HY000] [2002] …» — текст винятку видно користувачу.

**Після (ПР №8):** сторінка `500 — Сталася помилка` із загальним повідомленням; повний текст `PDOException` з файлом і рядком — лише в лозі сервера.

```php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_exception_handler(function (Throwable $exception): void {
    logException($exception);

    renderStatusPage(500, 'Сталася помилка', 'Не вдалося виконати запит. Спробуйте пізніше.');
});
```

### 6. Дії за GET-запитом і підтвердження видалення
`delete.php?id=1`, відкритий як звичайне посилання, повертає `405 Method Not Allowed`. Видалення виконується лише POST-формою з CSRF-токеном, а перед надсиланням `confirm()` питає підтвердження. `confirm()` сам по собі не є захистом: він працює лише в браузері, його не бачать `curl`, сторонні сторінки чи боти, тому справжній захист дають POST, CSRF-токен і перевірка автора на сервері.

### 7. Валідація на сервері
Форма з вимкненою браузерною перевіркою (атрибут `novalidate`) і даними «порожня назва, ціна `-5`, без категорії» не зберігається: сервер повертає форму з повідомленнями під полями, у базу нічого не записується.

## Запуск
1. У XAMPP Control Panel запустити **MySQL**.
2. Створити базу:
   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/schema.sql"
   ```
3. Запустити застосунок і сторінку для перевірки CSRF у двох вікнах командного рядка з папки `lab8`:
   ```
   php -S localhost:8000
   ```
   ```
   php -S localhost:8001 -t attack
   ```
4. Відкрити `http://localhost:8000` і увійти як `kateryna` / `kateryna123`.


## Результати перевірки

**Рис. 1. SQL-інʼєкція у фільтрі `category`: `' OR '1'='1` повертає 0 оголошень**

<img width="1919" height="935" alt="Знімок екрана 2026-12-19 144629" src="https://github.com/user-attachments/assets/bc421f6c-b9cf-4b77-aff8-e8b23a9c352f" />



<br><br>

**Рис. 2. XSS: payload у назві та описі збережено і показано як текст, скрипт не виконується**

<img width="1919" height="930" alt="image" src="https://github.com/user-attachments/assets/9d4c78cc-4233-4f4d-bc36-270f0612d5d5" />


<br><br>

**Рис. 3. CSRF до виправлення (ПР №4): стороння сторінка створила оголошення без відома користувача**

<img width="1909" height="940" alt="image" src="https://github.com/user-attachments/assets/6271f835-41c1-470f-aaf0-0297b370f53d" />


<br><br>

**Рис. 4. CSRF після виправлення (ПР №8): запит без токена відхилено з кодом `403`, спробу записано в лог**

<img width="1917" height="940" alt="image" src="https://github.com/user-attachments/assets/0fbd9352-b5b1-4385-bc1b-1133c5de885b" />


<br><br>

**Рис. 5. Спроба видалити чуже оголошення (підмінено `id`) відхилена з кодом `403`, спробу записано в лог**

<img width="1919" height="929" alt="image" src="https://github.com/user-attachments/assets/a5a868ef-f06a-459c-9623-e1cb9c625524" />


<br><br>

**Рис. 6. Помилка підключення до БД: користувач бачить загальну сторінку `500`, деталі `PDOException` — лише в лозі сервера**

<img width="1919" height="930" alt="image" src="https://github.com/user-attachments/assets/94314340-280e-472a-8aeb-aff989092c9a" />


<br><br>


## Висновки
Під час роботи я провела аудит застосунку практикумів №1–7 на SQL-інʼєкції, XSS, CSRF і незахищені форми. SQL-інʼєкцій і XSS не виявлено: усі запити з даними користувача виконуються через підготовлені запити, а вивід екранується через `htmlspecialchars()`, що підтвердили payload `' OR '1'='1` і `<img src=x onerror=alert(1)>`. Знайдено три вразливості: форми, що змінюють дані, не мали CSRF-захисту, будь-хто міг видалити чуже оголошення, а сторінки показували користувачу текст винятку `PDOException`. Їх усунено CSRF-токеном у сесії з перевіркою через `hash_equals()`, обліковими записами з `password_hash()` і перевіркою автора на сервері та в самому SQL-запиті, а також глобальним обробником винятків, який пише деталі в лог. `confirm()` залишено як зручність для користувача, але захист забезпечують POST-запит, CSRF-токен і серверні перевірки.
