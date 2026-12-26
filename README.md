# Ko-UKM Online Store

An online shop for a university cooperative store, replacing in-person purchases. This was my final year project at Universiti Kebangsaan Malaysia, and I was the only developer.

It is a student project, not the cooperative's official shop. Payments use the ToyyibPay **sandbox**, so no real money moves.

![The shop's home page, with a search bar, category menu and product photos](docs/shop.jpg)

## What it does
**Customers** can browse and search products, fill a cart, register, pay by online banking (FPX) and follow their orders.

**Admins** can manage products, categories and orders, see customers, get low-stock alerts, and view a sales report with a chart and CSV export.

![The admin dashboard, showing revenue, latest orders and low stock](docs/admin.jpg)

The pictures show invented customers and orders.

## How a payment is confirmed
1. Checkout saves the order as `pending` and asks ToyyibPay for a bill. Stock does not change yet
2. The customer pays on ToyyibPay's page
3. ToyyibPay notifies `toyyibpay_callback.php`. The shop does not trust that message: it asks ToyyibPay's server for the real status
4. If the payment is real, the order becomes `confirmed` and stock goes down. If it failed, the order is cancelled and stock is untouched

A repeated notification is ignored once an order is processed.

## Built with
PHP (PDO), MySQL/MariaDB, Bootstrap 5, JavaScript, Chart.js and the ToyyibPay API.

Database queries that use visitor input are prepared statements, and passwords are hashed with bcrypt.

## Run it
You need [XAMPP](https://www.apachefriends.org) with PHP 8.

1. Put this folder at `C:\xampp\htdocs\ko-ukm-store`, then start Apache and MySQL
2. In phpMyAdmin, import `database/schema.sql`
3. Copy `config/config.example.php` to `config/config.local.php` and add your own [ToyyibPay sandbox](https://dev.toyyibpay.com) keys
4. Open `http://localhost/ko-ukm-store`

To make an admin account, create a password hash:

```
C:\xampp\php\php.exe -r "echo password_hash('your-password', PASSWORD_BCRYPT);"
```

Then run this in phpMyAdmin with the hash it prints:

```sql
INSERT INTO admins (admin_name, admin_email, admin_pass)
VALUES ('Admin', 'admin@example.com', 'paste-the-hash-here');
```

Sign in at `/admin/login.php`.

ToyyibPay cannot reach `localhost`. To test a full payment, run `ngrok http 80` and set `SITE_URL` in `config.local.php` to the address it gives you.

## Updating an older database
Orders now keep the price paid, so changing a product's price does not change past sales. If your database was made before this, run:

```sql
ALTER TABLE orders ADD unit_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER order_amount;
UPDATE orders o JOIN products p ON p.product_id = o.product_id SET o.unit_price = p.product_price;
```

Older orders get today's price, because the original one was never saved.

## Folders
| Folder | Contents |
|---|---|
| `customer/pages` | Catalog, cart, checkout, login, orders and payment pages |
| `admin` | Dashboard, products, categories, orders, customers and reports |
| `config` | Database connection, ToyyibPay calls and settings |
| `database` | Tables and sample products |

Sample product photos are from [Unsplash](https://unsplash.com/license), free to use under its licence.

**Muhammad Luqman** · [LinkedIn](https://linkedin.com/in/luqman-rose)
