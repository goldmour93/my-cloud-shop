<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

$search = trim((string) ($_GET['q'] ?? ''));
$search = substr($search, 0, 100);
$genre = (string) ($_GET['genre'] ?? '');
if (!in_array($genre, ['', 'Science Fiction', 'Fantasy'], true)) {
    $genre = '';
}
$sort = (string) ($_GET['sort'] ?? 'featured');
$orderBy = match ($sort) {
    'price_asc' => 'p.price ASC, p.id ASC',
    'price_desc' => 'p.price DESC, p.id ASC',
    'newest' => 'p.id DESC',
    default => 'p.name ASC',
};
try {
    $where = ['p.is_active = 1'];
    $parameters = [];
    if ($genre !== '') {
        $where[] = 'p.genre = ?';
        $parameters[] = $genre;
    }
    if ($search !== '') {
        $where[] = '(p.name LIKE ? OR p.author LIKE ? OR p.sku LIKE ?)';
        array_push($parameters, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%');
    }
    $books = catalogue_records(
        'SELECT TOP (100) p.id, p.sku, p.name, p.author, p.genre, p.book_format, p.description, p.price, p.stock, p.cover_url
         FROM dbo.products AS p WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy,
        $parameters
    );
} catch (Throwable $e) {
    unavailable($e);
}
$signedIn = customer() !== null;

require APP_ROOT . '/Views/Store/catalog.php';
