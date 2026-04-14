#  Shopping Cart Backend System

A production-ready shopping cart API built with Laravel 10.x, designed for high scalability supporting 10M+ active carts and handling 100K concurrent flash sale users.

##  Requirements

- PHP >= 8.1
- Composer >= 2.x
- MySQL >= 8.0
- Redis >= 7.0
- Laravel Sanctum
- Predis (Redis driver)

##  Quick Installation

```bash
# 1. Extract the zip file
unzip shopping-cart-backend.zip
cd shopping-cart-backend

# 2. Install PHP dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Configure database in .env file
# DB_DATABASE=shopping_cart
# DB_USERNAME=root
# DB_PASSWORD=yourpassword

# 6. Run migrations
php artisan migrate

# 7. Start Redis server
redis-server

# 8. Start Laravel development server
php artisan serve


##  Package Installation

# Install required packages
composer require laravel/sanctum
composer require predis/predis

# Publish Sanctum configuration
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

## Environment Configuration (.env)

APP_NAME="Shopping Cart API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopping_cart
DB_USERNAME=root
DB_PASSWORD=yourpassword

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DOMAIN=localhost


##  API Endpoints


Method	Endpoint	                Description	                Auth
POST	/register	                Register new user	        No
POST	/login	                    Login user	                No
POST	/logout	                    Logout user	                Yes
GET	    /me	                        Get authenticated user	    Yes
GET	    /cart	                    Get cart contents	        No*
POST	/cart/add	                Add item to cart	        No*
PUT	    /cart/item/{itemId}	        Update quantity	            No*
DELETE	/cart/item/{itemId}	        Remove item	                No*
POST	/cart/coupon	            Apply coupon	            No*
POST	/cart/checkout	            Process checkout	        No*
GET	    /orders	                    Get user orders	            Yes
GET	    /orders/{orderId}	        Get specific order	        Yes
POST	/orders/{orderId}/cancel	Cancel order	            Yes
