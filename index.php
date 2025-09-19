<?php

declare(strict_types=1);
session_start();

/** Simple HTML escaper */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** CSRF token (single page, simple) */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

/** Categories for select */
$categories = ['Electronics', 'Books', 'Clothing', 'Groceries', 'Home'];

/** Initial in-memory products (multi-dimensional array) */
$products = [
    [
        'id' => 1,
        'name' => 'Wireless Mouse',
        'description' => 'Ergonomic 2.4GHz wireless mouse with adjustable DPI.',
        'price' => 15.99,
        'category' => 'Electronics',
    ],
    [
        'id' => 2,
        'name' => 'Cotton T-Shirt',
        'description' => 'Breathable 100% cotton t-shirt (unisex).',
        'price' => 9.50,
        'category' => 'Clothing',
    ],
];

/** Validation / submission state */
$errors = [];
$submittedData = [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
];

$globalError = '';
$successMessage = '';

/** Find next ID */
function nextId(array $list): int
{
    $max = 0;
    foreach ($list as $row) {
        $max = max($max, (int) ($row['id'] ?? 0));
    }
    return $max + 1;
}

/** Process POST (Add Product) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    if (!hash_equals($csrf_token, (string) ($_POST['csrf_token'] ?? ''))) {
        $globalError = 'Your session expired. Please reload and try again.';
    } else if ($action === 'add') {
        $submittedData['name'] = trim((string) ($_POST['name'] ?? ''));
        $submittedData['description'] = trim((string) ($_POST['description'] ?? ''));
        $submittedData['price'] = trim((string) ($_POST['price'] ?? ''));
        $submittedData['category'] = trim((string) ($_POST['category'] ?? ''));

        if ($submittedData['name'] === '') {
            $errors['name'] = 'Product name is required.';
        } elseif (mb_strlen($submittedData['name']) < 2 || mb_strlen($submittedData['name']) > 100) {
            $errors['name'] = 'Name must be between 2 and 100 characters.';
        }

        if ($submittedData['description'] === '') {
            $errors['description'] = 'Description is required.';
        } elseif (mb_strlen($submittedData['description']) < 10 || mb_strlen($submittedData['description']) > 500) {
            $errors['description'] = 'Description must be between 10 and 500 characters.';
        }

        if ($submittedData['price'] === '') {
            $errors['price'] = 'Price is required.';
        } else {
            $normalized = str_replace([',', ' '], ['', ''], $submittedData['price']);
            if (!is_numeric($normalized)) {
                $errors['price'] = 'Price must be a numeric value.';
            } else {
                $value = (float) $normalized;
                if ($value <= 0) {
                    $errors['price'] = 'Price must be greater than zero.';
                }
            }
        }

        if ($submittedData['category'] === '') {
            $errors['category'] = 'Category is required.';
        } elseif (!in_array($submittedData['category'], $categories, true)) {
            $errors['category'] = 'Invalid category selected.';
        }

        if (!$errors && !$globalError) {
            $new = [
                'id' => nextId($products),
                'name' => $submittedData['name'],
                'description' => $submittedData['description'],
                'price' => round((float) str_replace([',', ' '], ['', ''], $submittedData['price']), 2),
                'category' => $submittedData['category'],
            ];
            $products[] = $new;

            $_SESSION['flash_success'] = 'Product “' . e($new['name']) . '” added successfully.';

            $submittedData = ['name' => '', 'description' => '', 'price' => '', 'category' => ''];
        }
    }
}

if (!empty($_SESSION['flash_success'])) {
    $successMessage = (string) $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

function invalid(?string $field, array $errors): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>PHP Product Inventory</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>

<body class="bg-light">
    <div class="container py-4">
        <header class="mb-4">
            <h1 class="h3 mb-1">Product Inventory</h1>
        </header>

        <?php if ($globalError || $errors): ?>
            <div class="alert alert-danger" role="alert">
                <strong>We couldn’t save your product.</strong> Please fix the issues below and try again.
            </div>
        <?php endif; ?>

        <?php if ($successMessage): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $successMessage ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Product Table -->
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong>Products</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Description</th>
                                        <th scope="col" class="text-end">Price</th>
                                        <th scope="col">Category</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <th scope="row"><?= e((string) $p['id']) ?></th>
                                            <td><?= e($p['name']) ?></td>
                                            <td><?= e($p['description']) ?></td>
                                            <td class="text-end">$<?= number_format((float) $p['price'], 2) ?></td>
                                            <td><?= e($p['category']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Product Form -->
            <div class="col-12 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong>Add a Product</strong>
                    </div>
                    <div class="card-body">
                        <?php if ($globalError): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= e($globalError) ?>
                            </div>
                        <?php endif; ?>
                        <form method="post" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                            <input type="hidden" name="action" value="add">

                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control<?= invalid('name', $errors) ?>" id="name"
                                    name="name" value="<?= e($submittedData['name']) ?>"
                                    placeholder="e.g., Bluetooth Speaker">
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['name']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control<?= invalid('description', $errors) ?>" id="description"
                                    name="description" rows="3"
                                    placeholder="Short product details..."><?= e($submittedData['description']) ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="price" class="form-label">Price (USD)</label>
                                <input type="text" class="form-control<?= invalid('price', $errors) ?>" id="price"
                                    name="price" value="<?= e($submittedData['price']) ?>" placeholder="e.g., 19.99"
                                    inputmode="decimal">
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['price']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select<?= invalid('category', $errors) ?>" id="category"
                                    name="category">
                                    <option value="">Choose…</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat) ?>" <?= $submittedData['category'] === $cat ? 'selected' : '' ?>>
                                            <?= e($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category'])): ?>
                                    <div class="invalid-feedback">
                                        <?= e($errors['category']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Add Product</button>
                            </div>
                        </form>
                    </div>
                </div>
                <p class="text-muted small mt-3 mb-0">
                    <!-- Placeholder note for repository URL -->
                    GitHub repo: https://github.com/your-username/php-product-inventory
                </p>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS (for alerts, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>

</html>