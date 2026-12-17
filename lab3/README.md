# Практична робота №3: Основи ООП у PHP — класи, повторне використання коду

**Варіант 16:** Дошка оголошень.

## Завдання варіанта
- **Базовий клас:** `Listing` — `title`, `price`, `category`; метод `getInfo()`.
- **Похідний клас:** `UrgentListing extends Listing` — додає `urgencyReason`; перевизначає `getInfo()`.
- **Менеджер:** `Classifieds` — `addListing()`, `findByCategory()`, `cheapest()`.
- **Бібліотека функцій:** `formatPrice()`, `timeSincePosted()`.

## Структура
```
lab3/
├── classes/
│   ├── Listing.php
│   ├── UrgentListing.php
│   └── Classifieds.php
├── lib/
│   └── functions.php
├── index.php
├── style.css
└── README.md
```

## Що реалізовано
- **`Listing`** — 4 властивості з модифікатором `protected` (`title`, `price`, `category`, `postedAt`), конструктор з перевіркою даних (порожня назва або відʼємна ціна → `InvalidArgumentException`), гетери, `isUrgent()` і `getInfo()`, що повертає рядок «Назва — Категорія, Ціна».
- **`UrgentListing`** — успадковує `Listing`, додає `private` властивість `urgencyReason`; конструктор викликає `parent::__construct()`, а `getInfo()` доповнює `parent::getInfo()` міткою «[ТЕРМІНОВО]» і причиною; `isUrgent()` перевизначено.
- **`Classifieds`** — зберігає `private` масив обʼєктів `Listing`; методи `addListing()`, `getAll()`, `count()`, `findByCategory()` (фільтрація), `cheapest()` (пошук мінімальної ціни), `getCategories()`.
- **`lib/functions.php`** — `formatPrice()` (ціна з розділювачем тисяч), `timeSincePosted()` («25 хвилин тому», «2 дні тому») і допоміжна `pluralizeUk()` для правильних закінчень.
- **`index.php`** — підключає файли через `require_once`, створює обʼєкти обох класів, додає їх у менеджер і виводить HTML-таблицю; фільтр за категорією (`findByCategory()`) і найдешевше оголошення (`cheapest()`).

## Запуск
```bash
cd lab3
php -S localhost:8000
```
Відкрити `http://localhost:8000`.

## Перевірка
1. У таблиці виводяться всі 6 оголошень; для обʼєктів `UrgentListing` метод `getInfo()` показує розширену інформацію: мітку «[ТЕРМІНОВО]» і причину.
2. Стовпець «Клас» показує, обʼєктом якого класу є кожне оголошення (`Listing` або `UrgentListing`).
3. Фільтр «Категорія» → «Книги» → «Показати»: залишаються лише книги (`findByCategory()`).
4. Блок «Статистика» показує найдешевше оголошення (`cheapest()`).

## Висновки
Під час роботи я створила базовий клас `Listing` з інкапсульованими (`protected`) властивостями, конструктором і методом `getInfo()`, а також похідний клас `UrgentListing`, який через `extends` і `parent::` повторно використовує код батьківського класу та розширює його поведінку. Клас-менеджер `Classifieds` зберігає колекцію обʼєктів і виконує над нею пошук і фільтрацію. Класи й допоміжні функції винесено в окремі файли та підключено через `require_once`, тому код легко перевикористати в наступних лабораторних роботах.
