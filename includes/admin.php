<?php
$admin = requireUser(true);
$menu = ['inventory' => 'Products', 'categories' => 'Categories', 'customers' => 'Customers', 'admin-orders' => 'Orders', 'reviews' => 'Reviews'];
$navigation = '<nav class="filters" aria-label="Administration">';
foreach ($menu as $route => $label) {
    $navigation .= linkTo($route, $label, [], 'chip' . ($page === $route ? ' selected' : ''));
}
$navigation .= '</nav>';

function adminWrite(callable $operation, string $message, string $target): never
{
    try {
        $operation();
    } catch (PDOException $error) {
        if ($error->getCode() !== '23000') {
            throw $error;
        }
        reject('This change conflicts with an existing record or a record in use.');
    }
    flash($message);
    go($target);
}

switch ($page) {
    case 'admin':
        $stats = query("SELECT (SELECT COUNT(*) FROM products WHERE active=1) AS products,
            (SELECT COUNT(*) FROM users WHERE role='customer') AS customers, (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM product_reviews) AS reviews")->fetch();
        $content = '<div class="catalog">';
        foreach ($stats as $label => $count) {
            $content .= panel('<p class="eyebrow">' . h($label) . '</p><p class="price">' . h($count) . '</p>');
        }
        render('Store administration', $navigation . $content . '</div>');
        break;

    case 'inventory':
        if ($write) {
            query('UPDATE products SET active=0 WHERE id=?', [id(post('product'))]);
            flash('Product archived.');
            go('inventory');
        }
        $rows = [];
        foreach (query('SELECT id,name,price_cents,active FROM products ORDER BY id DESC')->fetchAll() as $product) {
            $rows[] = [h($product['name']), money((int) $product['price_cents']), $product['active'] ? 'Active' : 'Archived',
                linkTo('product-edit','Edit',['id' => $product['id']]),
                $product['active'] ? form('inventory', hidden('product',$product['id']) . submit('Archive'), [], 'compact') : ''];
        }
        render('Products', $navigation . linkTo('product-edit','Add product', [], 'button') . table(['Product','Price','Status','Edit','Archive'], $rows));
        break;

    case 'product-edit':
        $product = $resource ? query('SELECT * FROM products WHERE id=?', [$resource])->fetch()
            : ['name'=>'','description'=>'','price_cents'=>0,'category_id'=>0,'artwork'=>'desk','active'=>1];
        if (!$product) {
            stop(404, 'This product is unavailable.');
        }
        $styles = ['audio','camera','desk','travel','light','watch'];
        if ($write) {
            $name = trim(post('name'));
            $description = trim(post('description'));
            $price = trim(post('price'));
            $category = id(post('category'));
            $style = post('artwork');
            if ($name === '' || strlen($name) > 120 || $description === '' || strlen($description) > 4000
                || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', $price) || !in_array($style, $styles, true)
                || !query('SELECT id FROM categories WHERE id=?', [$category])->fetch()) {
                reject('Check the product name, description, price, category and image.');
            }
            [$dollars, $cents] = array_pad(explode('.', $price, 2), 2, '');
            $values = [$category,$name,$description,((int) $dollars * 100) + (int) str_pad($cents, 2, '0'),$style,post('active') === '1' ? 1 : 0];
            adminWrite(function () use ($resource, $values): void {
                if ($resource) {
                    query('UPDATE products SET category_id=?,name=?,description=?,price_cents=?,artwork=?,active=? WHERE id=?', [...$values,$resource]);
                } else {
                    query('INSERT INTO products (category_id,name,description,price_cents,artwork,active) VALUES (?,?,?,?,?,?)', $values);
                }
            }, 'Product saved.', 'inventory');
        }
        $categories = '';
        foreach (query('SELECT id,name FROM categories ORDER BY name')->fetchAll() as $category) {
            $categories .= '<option value="' . h($category['id']) . '"' . ((int) $product['category_id'] === (int) $category['id'] ? ' selected' : '') . '>' . h($category['name']) . '</option>';
        }
        $images = '';
        foreach ($styles as $style) {
            $images .= '<option' . ($style === $product['artwork'] ? ' selected' : '') . '>' . h($style) . '</option>';
        }
        $fields = control('name','Product name','text',$product['name'])
            . '<label>Description<textarea required name="description" maxlength="4000">' . h($product['description']) . '</textarea></label>'
            . control('price','Price in USD','text',number_format($product['price_cents'] / 100, 2, '.', ''),9)
            . '<label>Category<select name="category" required>' . $categories . '</select></label><label>Product image<select name="artwork">' . $images . '</select></label>'
            . '<label class="check"><input type="checkbox" name="active" value="1"' . ($product['active'] ? ' checked' : '') . '> Visible in storefront</label>';
        render($resource ? 'Edit product' : 'Add product', $navigation . panel(form('product-edit', $fields . submit('Save product'), ['id'=>$resource])));
        break;

    case 'categories':
        if ($write) {
            $operation = post('operation');
            $category = id(post('category'));
            $name = trim(post('name'));
            if (!in_array($operation,['save','delete'],true) || ($operation === 'save' && ($name === '' || strlen($name) > 80))) {
                reject('Enter a valid category name.');
            }
            adminWrite(function () use ($operation, $category, $name): void {
                if ($operation === 'delete') {
                    query('DELETE FROM categories WHERE id=?', [$category]);
                } elseif ($category) {
                    query('UPDATE categories SET name=? WHERE id=?', [$name,$category]);
                } else {
                    query('INSERT INTO categories (name) VALUES (?)', [$name]);
                }
            }, 'Category change saved.', 'categories');
        }
        $content = panel(form('categories', hidden('operation','save') . control('name','New category','text','',80) . submit('Add category')));
        foreach (query('SELECT id,name FROM categories ORDER BY name')->fetchAll() as $category) {
            $content .= panel(form('categories', hidden('category',$category['id']) . hidden('operation','save')
                . control('name','Category name','text',$category['name'],80) . submit('Rename'), [], 'compact')
                . form('categories', hidden('category',$category['id']) . hidden('operation','delete') . submit('Delete'), [], 'compact'));
        }
        render('Categories', $navigation . $content);
        break;

    case 'customers':
        $rows = [];
        foreach (query("SELECT id,name,username,email FROM users WHERE role='customer' ORDER BY id")->fetchAll() as $customer) {
            $rows[] = [linkTo('profile',$customer['name'],['id'=>$customer['id']]),h($customer['username']),h($customer['email'])];
        }
        render('Customers', $navigation . table(['Name','Username','Email'], $rows));
        break;

    case 'admin-orders':
        $rows = [];
        foreach (query('SELECT o.id,o.created_at,o.total_cents,u.name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC')->fetchAll() as $order) {
            $rows[] = [h($order['id']),h($order['name']),h($order['created_at']),money((int) $order['total_cents']),
                form('order', hidden('order_id',$order['id']) . submit('View order'), [], 'compact')];
        }
        render('All orders', $navigation . table(['Order','Customer','Placed','Total','Details'], $rows));
        break;

    case 'reviews':
        if ($write) {
            query('DELETE FROM product_reviews WHERE id=?', [id(post('review'))]);
            flash('Review removed.');
            go('reviews');
        }
        $rows = [];
        foreach (query('SELECT r.id,r.body,r.rating,p.name AS product,u.username FROM product_reviews r JOIN products p ON p.id=r.product_id
            JOIN users u ON u.id=r.user_id ORDER BY r.id DESC')->fetchAll() as $review) {
            // $rows[] = [h($review['product']),h($review['username']),h($review['rating']) . '/5',h($review['body']),
            //     form('reviews', hidden('review',$review['id']) . submit('Remove'), [], 'compact')];
            $rows[] = [h($review['product']),h($review['username']),h($review['rating']) . '/5',$review['body'],
                form('reviews', hidden('review',$review['id']) . submit('Remove'), [], 'compact')];
        }
        render('Review moderation', $navigation . table(['Product','Customer','Rating','Review','Moderate'], $rows));
        break;
}
