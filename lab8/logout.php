<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

requirePost();
verifyCsrf();

signOut();

setFlash('success', 'Ви вийшли з облікового запису.');

redirect('index.php');
