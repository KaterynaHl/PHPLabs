const LIST_URL = 'api_list.php';
const ADD_URL = 'api_add.php';
const SEARCH_DELAY_MS = 300;

const resultsContainer = document.getElementById('results');
const resultsCount = document.getElementById('results-count');
const searchInput = document.getElementById('search');
const addForm = document.getElementById('add-form');
const formStatus = document.getElementById('form-status');
const submitButton = document.getElementById('submit-button');

const priceFormatter = new Intl.NumberFormat('uk-UA', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
});

let searchTimer = null;
let currentRequest = null;

function formatPrice(price) {
    return `${priceFormatter.format(price)} грн`;
}

function showMessage(container, text, type) {
    const message = document.createElement('p');
    message.className = `status status-${type}`;
    message.textContent = text;

    container.replaceChildren(message);
}

function createRow(listing) {
    const row = document.createElement('tr');
    row.dataset.id = listing.id;

    const cells = [
        listing.id,
        listing.title,
        listing.category,
        formatPrice(listing.price),
    ];

    cells.forEach((value) => {
        const cell = document.createElement('td');
        cell.textContent = value;
        row.appendChild(cell);
    });

    row.lastElementChild.classList.add('nowrap');

    return row;
}

function createTable(listings) {
    const table = document.createElement('table');
    table.innerHTML = `
        <thead>
            <tr>
                <th>ID</th>
                <th>Назва</th>
                <th>Категорія</th>
                <th>Ціна</th>
            </tr>
        </thead>
        <tbody></tbody>
    `;

    const body = table.querySelector('tbody');
    listings.forEach((listing) => body.appendChild(createRow(listing)));

    return table;
}

function updateCount() {
    const rows = resultsContainer.querySelectorAll('tbody tr').length;
    resultsCount.textContent = `Знайдено оголошень: ${rows}`;
}

function renderListings(listings) {
    if (listings.length === 0) {
        showMessage(resultsContainer, 'Оголошень не знайдено.', 'info');
    } else {
        resultsContainer.replaceChildren(createTable(listings));
    }

    updateCount();
}

async function readError(response) {
    try {
        const data = await response.json();

        return data.error ?? `Помилка сервера (${response.status}).`;
    } catch (error) {
        return `Помилка сервера (${response.status}).`;
    }
}

async function loadListings(query = '') {
    if (currentRequest !== null) {
        currentRequest.abort();
    }

    currentRequest = new AbortController();

    const url = query === '' ? LIST_URL : `${LIST_URL}?q=${encodeURIComponent(query)}`;

    try {
        const response = await fetch(url, { signal: currentRequest.signal });

        if (!response.ok) {
            showMessage(resultsContainer, await readError(response), 'error');
            resultsCount.textContent = '';
            return;
        }

        renderListings(await response.json());
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        showMessage(resultsContainer, 'Не вдалося зʼєднатися з сервером. Перевірте, чи запущено сервер і MySQL.', 'error');
        resultsCount.textContent = '';
    }
}

function matchesSearch(listing) {
    const query = searchInput.value.trim().toLocaleLowerCase('uk-UA');

    return query === '' || listing.category.toLocaleLowerCase('uk-UA').includes(query);
}

function appendListing(listing) {
    let body = resultsContainer.querySelector('tbody');

    if (body === null) {
        resultsContainer.replaceChildren(createTable([]));
        body = resultsContainer.querySelector('tbody');
    }

    const row = createRow(listing);
    row.classList.add('row-new');
    body.appendChild(row);

    updateCount();
}

function showFieldErrors(errors) {
    ['title', 'price', 'category'].forEach((field) => {
        const input = addForm.elements[field];
        const message = errors[field] ?? '';

        document.getElementById(`${field}-error`).textContent = message;

        if (message === '') {
            input.removeAttribute('aria-invalid');
        } else {
            input.setAttribute('aria-invalid', 'true');
        }
    });
}

async function submitListing(event) {
    event.preventDefault();

    const payload = {
        title: addForm.elements.title.value.trim(),
        price: addForm.elements.price.value.trim(),
        category: addForm.elements.category.value,
    };

    showFieldErrors({});
    submitButton.disabled = true;

    try {
        const response = await fetch(ADD_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => ({}));

        if (response.status === 201) {
            if (matchesSearch(data)) {
                appendListing(data);
                showMessage(formStatus, `Оголошення «${data.title}» опубліковано (ID ${data.id}).`, 'success');
            } else {
                showMessage(formStatus, `Оголошення «${data.title}» опубліковано (ID ${data.id}), але воно не відповідає поточному пошуку.`, 'success');
            }

            addForm.reset();
            return;
        }

        showFieldErrors(data.errors ?? {});
        showMessage(formStatus, data.error ?? `Помилка сервера (${response.status}).`, 'error');
    } catch (error) {
        showMessage(formStatus, 'Не вдалося зʼєднатися з сервером. Оголошення не опубліковано.', 'error');
    } finally {
        submitButton.disabled = false;
    }
}

searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
        loadListings(searchInput.value.trim());
    }, SEARCH_DELAY_MS);
});

addForm.addEventListener('submit', submitListing);

loadListings();
