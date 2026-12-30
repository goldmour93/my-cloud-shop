<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once APP_ROOT . '/Auth/administrator.php';
$actor = require_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action !== 'save_product') {
        http_response_code(400);
        exit('Unknown action.');
    }

    $productId = (string) ($_POST['product_id'] ?? 'new');
    $sku = trim((string) ($_POST['sku'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? ''));
    $author = trim((string) ($_POST['author'] ?? ''));
    $genre = (string) ($_POST['genre'] ?? '');
    $bookFormat = (string) ($_POST['book_format'] ?? '');
    $description = trim((string) ($_POST['description'] ?? ''));
    $requestedCover = trim((string) ($_POST['cover_url'] ?? ''));
    if ($requestedCover === '' && preg_match('/^[0-9]{13}$/D', $sku)) {
        $requestedCover = 'https://covers.openlibrary.org/b/isbn/' . $sku . '-M.jpg?default=false';
    }
    $coverUrl = open_library_cover($requestedCover);
    if ($requestedCover !== '' && $coverUrl === '') {
        message('Use an Open Library ISBN cover URL (or leave the cover field empty).');
        redirect_to('admin.php');
    }
    $price = price_cents((string) ($_POST['price'] ?? ''));
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    $active = isset($_POST['is_active']) ? 1 : 0;
    if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{1,63}$/D', $sku)
        || $name === '' || strlen($name) > 120
        || $author === '' || strlen($author) > 120
        || !in_array($genre, ['Science Fiction', 'Fantasy'], true)
        || !in_array($bookFormat, ['Paperback', 'Hardback'], true)
        || strlen($description) > 1000
        || $price === null || $stock === false) {
        message('Check SKU, title, author, genre, format, description, price and stock.');
        redirect_to('admin.php');
    }

    $started = false;
    try {
        if (!sqlsrv_begin_transaction(db())) throw new RuntimeException('Cannot start inventory change.');
        $started = true;
        if ($productId === 'new') {
            $created = rows(sql('INSERT INTO dbo.products (sku, name, author, genre, book_format, description, price, stock, cover_url, is_active)
                 OUTPUT INSERTED.id VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                 [$sku, $name, $author, $genre, $bookFormat, $description, decimal($price), $stock, $coverUrl, $active]));
            if (!isset($created[0]['id'])) throw new RuntimeException('Missing product ID.');
            $id = (int)$created[0]['id'];
        } else {
            $id = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new DomainException('Invalid book identifier.');
            }
            $statement = sql('UPDATE dbo.products SET sku = ?, name = ?, author = ?, genre = ?, book_format = ?,
                                  description = ?, price = ?, stock = ?, cover_url = ?, is_active = ?, updated_at = SYSUTCDATETIME()
                              WHERE id = ?',
                              [$sku, $name, $author, $genre, $bookFormat, $description, decimal($price), $stock, $coverUrl, $active, $id]);
            $affected = sqlsrv_rows_affected($statement);
            sqlsrv_free_stmt($statement);
            if ($affected !== 1) {
                throw new DomainException('Book not found.');
            }
        }
        audit_admin($actor, $productId === 'new' ? 'book_created' : 'book_updated', $id);
        if (!sqlsrv_commit(db())) throw new RuntimeException('Cannot save inventory change.');
        $started = false;
        message('Book saved.');
    } catch (DomainException $e) {
        if ($started) sqlsrv_rollback(db());
        message($e->getMessage());
    } catch (Throwable $e) {
        if ($started) sqlsrv_rollback(db());
        security_event('admin_product_write_failed');
        message('Could not save the book. Ensure the SKU is unique and Azure SQL is available.');
    }
    redirect_to('admin.php');
}

try {
    $products = rows(sql('SELECT TOP (200) id, sku, name, author, genre, book_format, description, price, stock, cover_url, is_active FROM dbo.products ORDER BY id DESC'));
} catch (Throwable $e) {
    unavailable($e);
}

require APP_ROOT . '/Views/Admin/admin.php';
