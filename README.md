# ShopVuln

ShopVuln is a local e-commerce storefront and classroom companion for PHP 8.2, MySQL 8 and PDO. The Security Lab presents five fictional security cases alongside the store's working defenses.

## Quick start without existing MySQL credentials

From the project directory in Ubuntu (WSL), run `bash run-local.sh` as your regular Linux user. Open [ShopVuln](http://127.0.0.1:8787/). The first run prints the demo credentials and saves them to `~/.local/share/shopvuln/demo-accounts`. Subsequent runs reuse the data. Press Ctrl+C in the terminal to stop the PHP server and the private MySQL instance.

This option requires the MySQL server and client binaries and uses a private Unix socket. Set `SHOPVULN_PORT` to select a different PHP port, or `SHOPVULN_LOCAL_STATE` to select a different data directory.

## Manual installation with an existing MySQL account

1. Use a local MySQL instance and an administrative MySQL account to import the schema into a fresh database.

   ```sh
   mysql -u root -p < database/shopvuln.sql
   ```

2. In MySQL, create a local application account. Substitute a unique database password for the placeholder.

   ```sql
   CREATE USER 'shopvuln'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-local-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON shopvuln.* TO 'shopvuln'@'127.0.0.1';
   ```

3. In the same shell, set the database password and seed demo customers, an administrator, six products, reviews and orders. Keep the generated credentials for class. Re-running setup preserves existing passwords.

   ```sh
   read -rsp 'Database password: ' SHOPVULN_DB_PASSWORD
   export SHOPVULN_DB_PASSWORD
   printf '\n'
   php setup.php
   ```

   The default database connection is `mysql:host=127.0.0.1;dbname=shopvuln;charset=utf8mb4`. Use `SHOPVULN_DSN` and `SHOPVULN_DB_USER` to override it. Use the `pdo_mysql` extension.

4. Start the local server and open [ShopVuln](http://127.0.0.1:8787/).

   ```sh
   php -S 127.0.0.1:8787 -t public
   ```

For Apache, create a loopback-only listener and virtual host with an absolute `DocumentRoot` ending in `/public`. Give that directory a matching `<Directory>` section with `Require local` and `Options -Indexes`. Set `DirectoryIndex index.php`. Provide the three database environment variables to whichever PHP SAPI runs the site. The SQL script, setup script and configuration live outside the document root.

## Storefront walkthrough

- Browse by category or search by product name or description. Open any product to see its details and reviews.
- Register with fictional details or use seeded customer `alex` or `sam`. Sign in to post or update a review and add products to your cart. Set a quantity to zero to remove that item. Checkout creates a demo order, snapshots prices, and clears the cart.
- Open **Account** to see your profile, orders, delivery addresses, and credential settings. Password changes invalidate existing sessions. Email changes use an in-app verification code and expire after 15 minutes.
- Sign in as `manager` to add, edit or archive products, manage categories, view customers and orders, and moderate reviews. Archived products retain their order history and can be republished from the editor. Categories in use must be reassigned before deletion.

## Classroom walkthrough

Open the [Security Lab](http://127.0.0.1:8787/security-lab/) for teaching notes, expected outcomes and direct links to secure exercises.

| Lesson | Exercise | Expected result |
| --- | --- | --- |
| IDOR | Sign in as Alex, open Profile, then open an order and its delivery address from Orders. Repeat as Sam. | Each customer sees their own records. The administrator can access the records needed for store management. |
| Stored and reflected XSS | Search for the text `<Studio>`. Save a review containing the same text and reload the product page. | The angle brackets appear as text in the search heading and saved review. |
| SQL injection | Compare an incorrect password for a known username with an incorrect password for an unused username. Discuss how bound query parameters preserve the structure of the lookup. | Both login attempts show a generic failure. |
| Authentication and sessions | Use the lesson link to open Administration as a customer. Sign out, then revisit Account. | The admin page returns 403. Account requires a fresh sign-in. |
| CSRF | Open email settings, request a change and complete the simulated inbox verification. Discuss how a session-bound token protects the email, password and product forms. | The email changes after verification. The server rejects submissions with missing or invalid form tokens. |

Use fictional account information throughout. The additional lesson covers server-side validation and recovery design. Login attempts are capped per client address at ten per five-minute window. Because the lab runs on loopback, browsers on the same machine share that limit.

Product illustrations are included as PNGs. Regenerate them with `php tools/product-art.php` using the GD extension.
