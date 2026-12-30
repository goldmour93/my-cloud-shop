# Catalogue setup and sources

## The 8 real books shown in the catalogue

| Genre | Book | Author | ISBN-13 (used as the product SKU) | Format |
| --- | --- | --- | --- | --- |
| Science Fiction | Dune | Frank Herbert | 9780441172719 | Paperback |
| Science Fiction | Project Hail Mary | Andy Weir | 9780593135204 | Hardback |
| Science Fiction | Leviathan Wakes | James S. A. Corey | 9780316129084 | Paperback |
| Science Fiction | Neuromancer | William Gibson | 9780441569595 | Paperback |
| Fantasy | Mistborn: The Final Empire | Brandon Sanderson | 9781250318541 | Paperback |
| Fantasy | The Way of Kings | Brandon Sanderson | 9780765326355 | Hardback |
| Fantasy | The Hobbit | J. R. R. Tolkien | 9780547928227 | Paperback |
| Fantasy | The Name of the Wind | Patrick Rothfuss | 9780756404741 | Paperback |

**Cover-image policy:** The catalogue displays the published book covers from [Open Library's cover service](https://openlibrary.org/dev/docs/api/covers), using ISBN URLs such as https://covers.openlibrary.org/b/isbn/9781250318541-M.jpg?default=false. These are **externally served images**, not copied binary cover files in this repository. Open Library recommends linking directly to its cover service for public-facing book listings and appreciates backlinks. The catalogue links each ISBN to its Open Library edition page. Some editions may not have a cover, or Open Library may occasionally be unavailable: the CSS-designed cover acts as a visual fallback. Artwork remains copyrighted by the respective owners; discoverability does not imply permission to reproduce or sell artwork independently. Do not substitute these for confirmed publisher-licensed assets in a commercial launch.

## IMPORTANT: Azure SQL setup (run in this exact order)

The GitHub pull request only updates code. **It cannot run SQL in the Azure Portal.** In your existing `callumitaly` Azure SQL database, open **Query editor → New query** and run the two scripts below as **two separate executions**:

**1. Prepare the database structure** — [db/01_prepare_real_books.sql](../db/01_prepare_real_books.sql).

This creates shop tables when missing, or adds missing book fields `author`, `genre`, `book_format` and `cover_url` to the existing `dbo.products` table. Also adds the author snapshot column to order items. Does **not** delete books or orders.

**2. Replace the catalogue** — [db/02_replace_catalogue.sql](../db/02_replace_catalogue.sql).

**Destructive to old demo inventory:** Deletes all current shopping-basket rows. Deactivates all existing products. Physically removes obsolete products *only when no saved order references them*, so old order history survives. Keeps referenced historical products hidden. Inserts/activates the eight published books with their ISBNs and Open Library cover URLs. Can be rerun without duplicating book SKUs or resetting stock on already-present books.

**Do not run Script 2 until Script 1 has succeeded.** If Azure Query editor reports a missing column, open a *new query* after completing Script 1; Azure SQL can compile column references early within the same query batch.

Then verify:

```sql
SELECT sku AS ISBN13, name AS Title, author, genre, book_format,
       price, stock, is_active, cover_url
FROM dbo.products
WHERE is_active = 1
ORDER BY genre, name;
```

Expected result: **eight active ISBN listings**, four science fiction and four fantasy. The schema and catalogue are **not** changed merely by merging the PR.

## Book information / edition references

- [Mistborn ISBN / edition](https://www.brownsbfs.co.uk/Product/Sanderson-Brandon/Mistborn/9781250318541)
- [The Way of Kings hardcover ISBN](https://www.brownsbfs.co.uk/Product/Sanderson-Brandon/The-Way-of-Kings/9780765326355)
- [Dune publisher details](https://www.penguinrandomhouseretail.com/book/?isbn=9780441172719)
- [Project Hail Mary publisher details](https://www.penguinrandomhouseretail.com/book/?isbn=9780593135204)
- [Leviathan Wakes publisher details](https://www.hbgacademic.com/titles/james-s-a-corey/leviathan-wakes/9780316129084/)
- [Neuromancer ISBN](https://www.brownsbfs.co.uk/Product/Gibson-William/Neuromancer/9780441569595)
- [The Hobbit edition details](https://www.tolkienbooks.us/hob/us/tpb/the-hobbit-2012)
- [The Name of the Wind publisher details](https://astrapublishinghouse.com/product/the-name-of-the-wind-9780756404741/)
