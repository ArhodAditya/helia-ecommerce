<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/product_helpers.php';

$id = readInputText($_GET, 'id');
$isEdit = $id !== '';

$product = [
    'name' => '',
    'category_id' => '',
    'serial_number' => '',
    'description' => '',
    'price' => '',
    'stock' => '',
    'color_variants' => '',
    'image' => '',
    'is_trending' => 0,
    'is_exclusive' => 0,
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if (!$product) {
        $_SESSION['message'] = 'Product not found.';
        $_SESSION['message_type'] = 'danger';
        header('Location: products.php');
        exit;
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$categoryNames = array_column($categories, 'name', 'id');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product['name'] = trim(readInputText($_POST, 'name'));
    $product['category_id'] = readInputText($_POST, 'category_id');
    $product['serial_number'] = strtoupper(trim(readInputText($_POST, 'serial_number')));
    $product['description'] = normalizeProductSpecs(readInputText($_POST, 'description'));
    $product['price'] = trim(readInputText($_POST, 'price'));
    $product['stock'] = trim(readInputText($_POST, 'stock'));
    $product['color_variants'] = trim(str_replace(' ', '', readInputText($_POST, 'color_variants')), ',');
    $product['is_trending'] = isset($_POST['is_trending']) ? 1 : 0;
    $product['is_exclusive'] = isset($_POST['is_exclusive']) ? 1 : 0;

    if ($product['name'] === '') {
        $errors[] = 'Product name is required.';
    }

    if (!in_array($product['category_id'], array_column($categories, 'id'))) {
        $errors[] = 'Please select a category.';
    }

    if ($product['serial_number'] !== '') {
        if (strlen($product['serial_number']) < 3 || strlen($product['serial_number']) > 50 || !preg_match('/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', $product['serial_number'])) {
            $errors[] = 'Serial number can only use letters, numbers and single dashes (3 to 50 characters), like HL-ELEC-1025.';
        } elseif (serialNumberExists($pdo, $product['serial_number'], $isEdit ? $id : 0)) {
            $errors[] = 'Serial number ' . $product['serial_number'] . ' is already used by another product. Please enter a different one or leave it blank to auto-generate.';
        }
    }

    if (count(getProductSpecs($product['description'])) > 20) {
        $errors[] = 'Please keep product details to 20 points or fewer.';
    }

    if (!is_numeric($product['price']) || $product['price'] < 0) {
        $errors[] = 'Price must be a valid number (0 or more).';
    }

    if (!ctype_digit($product['stock'])) {
        $errors[] = 'Stock quantity must be a whole number (0 or more).';
    }

    if ($product['color_variants'] !== '') {
        foreach (explode(',', $product['color_variants']) as $color) {
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $errors[] = 'Color variants must be hex codes separated by commas, like #000000,#0d6efd.';
                break;
            }
        }
    }

    $hasNewImage = isset($_FILES['image']) && is_int($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasNewImage) {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed. Please try again.';
        } elseif (!in_array($extension, $allowedExtensions)) {
            $errors[] = 'Only JPG, JPEG, PNG and WEBP images are allowed.';
        } elseif (!in_array(mime_content_type($_FILES['image']['tmp_name']), $allowedTypes)) {
            $errors[] = 'The selected file is not a real image.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be 2 MB or smaller.';
        }
    }

    if (empty($errors) && $product['serial_number'] === '') {
        $product['serial_number'] = generateSerialNumber($pdo, $categoryNames[$product['category_id']] ?? '', $isEdit ? $id : 0);
    }

    if (empty($errors)) {
        $oldImage = $product['image'];

        if ($hasNewImage) {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }

            $fileName = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $extension;

            if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $fileName)) {
                $product['image'] = 'uploads/' . $fileName;
            } else {
                $errors[] = 'Could not save the uploaded image.';
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare('
                    UPDATE products
                    SET category_id = ?, serial_number = ?, name = ?, description = ?, price = ?, stock = ?,
                        color_variants = ?, image = ?, is_trending = ?, is_exclusive = ?
                    WHERE id = ?
                ');
                $stmt->execute([
                    $product['category_id'],
                    $product['serial_number'],
                    $product['name'],
                    $product['description'],
                    $product['price'],
                    $product['stock'],
                    $product['color_variants'],
                    $product['image'],
                    $product['is_trending'],
                    $product['is_exclusive'],
                    $id,
                ]);

                if ($hasNewImage && !empty($oldImage) && file_exists('../' . $oldImage)) {
                    unlink('../' . $oldImage);
                }

                $_SESSION['message'] = 'Product updated successfully. Serial number: ' . $product['serial_number'] . '.';
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO products (category_id, serial_number, name, description, price, stock, color_variants, image, is_trending, is_exclusive)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $product['category_id'],
                    $product['serial_number'],
                    $product['name'],
                    $product['description'],
                    $product['price'],
                    $product['stock'],
                    $product['color_variants'],
                    $product['image'],
                    $product['is_trending'],
                    $product['is_exclusive'],
                ]);

                $_SESSION['message'] = 'Product added successfully with serial number ' . $product['serial_number'] . '.';
            }

            $_SESSION['message_type'] = 'success';
            header('Location: products.php');
            exit;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            $errors[] = 'Serial number ' . $product['serial_number'] . ' was just taken by another product. Please save again to get a new one.';
            $product['serial_number'] = '';
        }
    }
}

$pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
$activePage = $isEdit ? 'products.php' : 'product_form.php';
require_once 'includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="150" value="<?= e($product['name']) ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select a category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" data-serial-prefix="<?= e(getSerialPrefix($category['name'])) ?>" <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                        <?= e($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($categories)): ?>
                                <div class="form-text text-danger">No categories yet. <a href="categories.php">Add a category first.</a></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <label for="serial_number" class="form-label">Serial Number</label>
                            <input type="text" class="form-control text-uppercase font-monospace" id="serial_number" name="serial_number" maxlength="50" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+)*" value="<?= e($product['serial_number']) ?>" placeholder="Leave blank to auto-generate">
                            <div class="form-text" id="serialHelp">Unique code, e.g. HL-ELEC-1025. Leave blank and Helia creates one for you.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Product Details <span class="text-body-secondary small">(one point per line)</span></label>
                        <textarea class="form-control" id="description" name="description" rows="7" placeholder="Material: full-grain cowhide leather&#10;Size: 183cm x 61cm&#10;Battery: up to 7 days of typical use&#10;Warranty: 6 months service warranty&#10;Best for: Eid gifts and everyday use"><?= e($product['description']) ?></textarea>
                        <div class="form-text">Write each detail on its own line. Use <strong>Label: value</strong> to show the label in bold on the product page. Up to 20 points.</div>
                        <div class="border rounded-3 p-3 mt-2">
                            <div class="small fw-semibold mb-2">Preview</div>
                            <ul class="spec-preview" id="specPreview"></ul>
                            <div class="small text-body-secondary" id="specEmpty">Start typing to preview the bullet points.</div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="price" class="form-label">Price (BDT)</label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" value="<?= e($product['price']) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="stock" class="form-label">Stock Quantity</label>
                            <input type="number" class="form-control" id="stock" name="stock" min="0" step="1" value="<?= e($product['stock']) ?>" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <label for="image" class="form-label">Product Image</label>
                    <?php if (productImageExists($product['image'])): ?>
                        <img id="imagePreview" src="../<?= e($product['image']) ?>" alt="Current product image" class="image-preview mb-2">
                    <?php else: ?>
                        <img id="imagePreview" alt="Image preview" class="image-preview mb-2 d-none">
                    <?php endif; ?>
                    <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text">JPG, JPEG, PNG or WEBP, max 2 MB.<?= $isEdit ? ' Leave empty to keep the current image.' : '' ?></div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <label for="color_variants" class="form-label">Color Variants</label>
                    <input type="text" class="form-control mb-2" id="color_variants" name="color_variants" placeholder="#000000,#0d6efd" value="<?= e($product['color_variants']) ?>">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <input type="color" class="form-control form-control-color" id="colorPicker" value="#0d6efd" title="Pick a color">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="addColor">Add color</button>
                    </div>
                    <div id="colorPreview" class="d-flex flex-wrap gap-1"></div>
                    <div class="form-text">Comma-separated hex codes.</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_trending" name="is_trending" value="1" <?= $product['is_trending'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_trending">Mark as Trending</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_exclusive" name="is_exclusive" value="1" <?= !empty($product['is_exclusive']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_exclusive">Mark as Exclusive</label>
                    </div>
                    <div class="form-text">Exclusive products appear in the Exclusive Collection on the homepage and in the shop filter.</div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-check-lg"></i> <?= $isEdit ? 'Update Product' : 'Save Product' ?>
                </button>
                <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </div>
    </div>
</form>

<script>
    const colorInput = document.getElementById('color_variants');
    const colorPreview = document.getElementById('colorPreview');
    const descriptionInput = document.getElementById('description');
    const specPreview = document.getElementById('specPreview');
    const specEmpty = document.getElementById('specEmpty');
    const categorySelect = document.getElementById('category_id');
    const serialInput = document.getElementById('serial_number');

    function showColors() {
        colorPreview.innerHTML = '';

        colorInput.value.split(',').forEach(function (color) {
            color = color.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(color)) {
                const dot = document.createElement('span');
                dot.className = 'color-dot';
                dot.style.backgroundColor = color;
                dot.title = color;
                colorPreview.appendChild(dot);
            }
        });
    }

    function showSpecs() {
        specPreview.innerHTML = '';

        descriptionInput.value.split(/\r?\n/).forEach(function (line) {
            line = line.replace(/^\s*(?:[-*•]\s+)?/, '').trim();

            if (line === '') {
                return;
            }

            const item = document.createElement('li');
            const parts = line.split(':');

            if (parts.length > 1 && parts[0].trim() !== '' && parts.slice(1).join(':').trim() !== '') {
                const label = document.createElement('strong');
                label.textContent = parts[0].trim() + ': ';
                item.appendChild(label);
                item.appendChild(document.createTextNode(parts.slice(1).join(':').trim()));
            } else {
                item.textContent = line;
            }

            specPreview.appendChild(item);
        });

        specEmpty.classList.toggle('d-none', specPreview.children.length > 0);
    }

    function showSerialHint() {
        const option = categorySelect.options[categorySelect.selectedIndex];
        const prefix = option ? option.getAttribute('data-serial-prefix') : '';

        serialInput.placeholder = prefix ? 'Leave blank for ' + prefix + '-XXXX' : 'Leave blank to auto-generate';
    }

    document.getElementById('addColor').addEventListener('click', function () {
        const newColor = document.getElementById('colorPicker').value;
        colorInput.value = colorInput.value.trim() === '' ? newColor : colorInput.value.trim() + ',' + newColor;
        showColors();
    });

    colorInput.addEventListener('input', showColors);
    descriptionInput.addEventListener('input', showSpecs);
    categorySelect.addEventListener('change', showSerialHint);
    showColors();
    showSpecs();
    showSerialHint();

    document.getElementById('image').addEventListener('change', function () {
        const preview = document.getElementById('imagePreview');

        if (this.files.length > 0) {
            preview.src = URL.createObjectURL(this.files[0]);
            preview.classList.remove('d-none');
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>
