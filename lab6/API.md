# API «Дошка оголошень» — контракт

Єдина точка входу: `api.php`. Ресурс, ідентифікатор і дія передаються параметрами URL.

Базова адреса під час локального запуску: `http://localhost:8000/api.php`

## Формат відповіді

Усі відповіді мають тип `Content-Type: application/json; charset=utf-8` і однакову структуру.

Успіх:
```json
{
    "success": true,
    "data": { }
}
```

Помилка:
```json
{
    "success": false,
    "error": "Опис помилки",
    "fields": {
        "назва_поля": "Що саме з полем не так"
    }
}
```
Ключ `fields` є лише в помилках валідації (`400`).

## Ресурс `listings`

Поля запису:

| Поле | Тип | Опис |
|---|---|---|
| `id` | integer | Ідентифікатор, створюється автоматично |
| `title` | string | Назва оголошення, 3–100 символів |
| `price` | number | Ціна в гривнях, від 0 |
| `category` | string | Одна з категорій: `Побутова техніка`, `Книги`, `Меблі`, `Для дому`, `Електроніка` |

## Маршрути

| Метод | URL | Тіло запиту | Успіх | Помилки |
|---|---|---|---|---|
| GET | `api.php?resource=listings` | — | `200` список оголошень | — |
| GET | `api.php?resource=listings&id={id}` | — | `200` одне оголошення | `400` некоректний id, `404` немає такого id |
| POST | `api.php?resource=listings` | `title`, `price`, `category` | `201` створене оголошення + заголовок `Location` | `400` бракує поля / некоректне значення / некоректний JSON |
| POST | `api.php?resource=listings&action=stats` | `category` | `200` найдешевше оголошення в категорії | `400` не вказано або невідома категорія, `404` у категорії немає оголошень |

Загальні помилки для будь-якого маршруту:

| Ситуація | Код |
|---|---|
| Невідомий або відсутній `resource` | `404 Not Found` |
| Метод, крім `GET` і `POST` (наприклад, `PUT`, `DELETE`) | `405 Method Not Allowed`, заголовок `Allow: GET, POST` |
| `POST` з параметром `id` | `405 Method Not Allowed`, заголовок `Allow: GET` |
| `GET` з `action=stats` | `405 Method Not Allowed`, заголовок `Allow: POST` |
| Невідоме значення `action` | `400 Bad Request` |
| Помилка бази даних | `500 Internal Server Error` |

Тіло POST-запиту приймається у форматі JSON (`Content-Type: application/json`) або як звичайна форма (`application/x-www-form-urlencoded`).

## Приклади

### Список оголошень
```
GET /api.php?resource=listings
```
`200 OK`
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "title": "Продам холодильник",
            "price": 4000,
            "category": "Побутова техніка"
        },
        {
            "id": 2,
            "title": "Продам збірку віршів Сергія Жадана",
            "price": 300,
            "category": "Книги"
        }
    ]
}
```

### Одне оголошення
```
GET /api.php?resource=listings&id=2
```
`200 OK`
```json
{
    "success": true,
    "data": {
        "id": 2,
        "title": "Продам збірку віршів Сергія Жадана",
        "price": 300,
        "category": "Книги"
    }
}
```

```
GET /api.php?resource=listings&id=999
```
`404 Not Found`
```json
{
    "success": false,
    "error": "Оголошення з id 999 не знайдено."
}
```

### Створення оголошення
```
POST /api.php?resource=listings
Content-Type: application/json

{
    "title": "Продам велосипед",
    "price": 3200,
    "category": "Для дому"
}
```
`201 Created`, `Location: api.php?resource=listings&id=7`
```json
{
    "success": true,
    "data": {
        "id": 7,
        "title": "Продам велосипед",
        "price": 3200,
        "category": "Для дому"
    }
}
```

Без обовʼязкових полів, `{"title": "Продам ноутбук"}`:

`400 Bad Request`
```json
{
    "success": false,
    "error": "Некоректні дані оголошення.",
    "fields": {
        "price": "Поле обовʼязкове.",
        "category": "Поле обовʼязкове."
    }
}
```

### Доменна дія `stats`: найдешевше оголошення в категорії
```
POST /api.php?resource=listings&action=stats
Content-Type: application/json

{
    "category": "Книги"
}
```
`200 OK`
```json
{
    "success": true,
    "data": {
        "category": "Книги",
        "total": 2,
        "cheapest": {
            "id": 6,
            "title": "Віддам підручник з вищої математики",
            "price": 0,
            "category": "Книги"
        }
    }
}
```

Категорія без оголошень, `{"category": "Електроніка"}`:

`404 Not Found`
```json
{
    "success": false,
    "error": "У категорії «Електроніка» немає оголошень."
}
```

### Непідтримуваний метод
```
DELETE /api.php?resource=listings&id=1
```
`405 Method Not Allowed`, `Allow: GET, POST`
```json
{
    "success": false,
    "error": "Метод DELETE не підтримується для ресурсу listings. Дозволено: GET, POST."
}
```
