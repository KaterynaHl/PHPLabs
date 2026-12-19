<form class="listing-form" method="post" action="<?= e($formAction) ?>">

    <?= csrfField() ?>

    <?php if (isset($formId)): ?>
        <input type="hidden" name="id" value="<?= (int) $formId ?>">
    <?php endif; ?>

    <div class="field">
        <label for="title">Назва оголошення</label>
        <input
            type="text"
            id="title"
            name="title"
            value="<?= e($values['title']) ?>"
            required
            minlength="3"
            maxlength="100"
            placeholder="Наприклад, Продам велосипед"
            <?= isset($errors['title']) ? 'aria-invalid="true"' : '' ?>
        >
        <p class="field-error"><?= e($errors['title'] ?? '') ?></p>
    </div>

    <div class="field">
        <label for="description">Опис</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            maxlength="1000"
            placeholder="Стан, умови, як звʼязатися"
            <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>
        ><?= e($values['description']) ?></textarea>
        <p class="field-error"><?= e($errors['description'] ?? '') ?></p>
    </div>

    <div class="field">
        <label for="price">Ціна, грн</label>
        <input
            type="number"
            id="price"
            name="price"
            value="<?= e($values['price']) ?>"
            required
            min="0"
            step="0.01"
            placeholder="0"
            <?= isset($errors['price']) ? 'aria-invalid="true"' : '' ?>
        >
        <p class="field-error"><?= e($errors['price'] ?? '') ?></p>
    </div>

    <div class="field">
        <label for="category">Категорія</label>
        <select
            id="category"
            name="category"
            required
            <?= isset($errors['category']) ? 'aria-invalid="true"' : '' ?>
        >
            <option value="" <?= $values['category'] === '' ? 'selected' : '' ?> disabled>Оберіть категорію</option>
            <?php foreach (CATEGORIES as $category): ?>
                <option
                    value="<?= e($category) ?>"
                    <?= $values['category'] === $category ? 'selected' : '' ?>
                ><?= e($category) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="field-error"><?= e($errors['category'] ?? '') ?></p>
    </div>

    <button type="submit"><?= e($submitLabel) ?></button>

</form>
