const FILTER_STORAGE_KEY = 'adsCategoryFilter';
const PHONE_PATTERN = /^(\+38)?0\d{9}$/;

function readStorage(key) {
    try {
        return localStorage.getItem(key);
    } catch (error) {
        return null;
    }
}

function writeStorage(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch (error) {
        console.warn('localStorage недоступне:', error);
    }
}

function applyCategoryFilter(category) {
    const rows = document.querySelectorAll('#adsTable tbody tr');
    const emptyMessage = document.getElementById('emptyMessage');
    let visibleCount = 0;

    rows.forEach((row) => {
        const isVisible = category === '' || row.dataset.category === category;
        row.hidden = !isVisible;

        if (isVisible) {
            visibleCount += 1;
        }
    });

    emptyMessage.hidden = visibleCount > 0;
}

function initCategoryFilter() {
    const filter = document.getElementById('categoryFilter');
    const savedCategory = readStorage(FILTER_STORAGE_KEY);
    const hasSavedOption = Array.from(filter.options).some((option) => option.value === savedCategory);

    if (savedCategory !== null && hasSavedOption) {
        filter.value = savedCategory;
    }

    applyCategoryFilter(filter.value);

    filter.addEventListener('change', () => {
        writeStorage(FILTER_STORAGE_KEY, filter.value);
        applyCategoryFilter(filter.value);
    });
}

function showFieldError(form, fieldName, message) {
    const field = form.elements[fieldName];
    const errorElement = document.getElementById(`${fieldName}-error`);

    errorElement.textContent = message;

    if (message === '') {
        field.removeAttribute('aria-invalid');
    } else {
        field.setAttribute('aria-invalid', 'true');
    }
}

function validateForm(form) {
    const errors = {
        title: '',
        price: '',
        phone: '',
    };

    const title = form.elements.title.value.trim();
    const price = form.elements.price.value.trim();
    const phone = form.elements.phone.value.replace(/[\s()\-]/g, '');

    if (title.length < 3 || title.length > 100) {
        errors.title = 'Назва має містити від 3 до 100 символів.';
    }

    if (price === '' || Number.isNaN(Number(price)) || Number(price) < 0) {
        errors.price = 'Ціна має бути числом не менше 0.';
    }

    if (!PHONE_PATTERN.test(phone)) {
        errors.phone = 'Телефон має бути у форматі +380XXXXXXXXX або 0XXXXXXXXX.';
    }

    return errors;
}

function initFormValidation() {
    const form = document.getElementById('adForm');

    form.addEventListener('submit', (event) => {
        const errors = validateForm(form);
        let hasErrors = false;

        Object.entries(errors).forEach(([fieldName, message]) => {
            showFieldError(form, fieldName, message);

            if (message !== '') {
                hasErrors = true;
            }
        });

        if (hasErrors) {
            event.preventDefault();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCategoryFilter();
    initFormValidation();
});
