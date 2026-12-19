<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (currentUser() !== null) {
    redirect('index.php');
}

$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $user = $username === '' ? null : (new UserRepository(db()))->findByUsername($username);

    if ($user !== null && password_verify($password, $user['password_hash'])) {
        signIn($user);

        setFlash('success', sprintf('Вітаємо, %s!', $user['username']));
        redirect('index.php');
    }

    $error = 'Невірний логін або пароль.';
}

$pageTitle = 'Вхід';

?>
<?php require __DIR__ . '/partials/header.php'; ?>

        <section class="card narrow">

            <h2>Вхід</h2>

            <?php if ($error !== ''): ?>
                <div class="notice notice-error" role="alert">
                    <p><?= e($error) ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php">

                <?= csrfField() ?>

                <div class="field">
                    <label for="username">Логін</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>" required autocomplete="username">
                </div>

                <div class="field">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>

                <button type="submit">Увійти</button>

            </form>

        </section>

<?php require __DIR__ . '/partials/footer.php'; ?>
