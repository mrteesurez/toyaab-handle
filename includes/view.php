<?php
/**
 * Tiny view renderer: views/<name>.php wrapped in the shared layout.
 */

declare(strict_types=1);

function th_view(string $name, array $data = [], bool $withLayout = true): void
{
    $file = th_config('paths.views') . '/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("View not found: {$name}");
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $file;
    $content = ob_get_clean();

    if (!$withLayout) {
        echo $content;

        return;
    }

    $title       = $data['title'] ?? th_config('app.name');
    $description = $data['description'] ?? 'Claim your Toyaab Handle and build your digital identity.';

    require th_config('paths.views') . '/layouts/header.php';
    echo $content;
    require th_config('paths.views') . '/layouts/footer.php';
}
