<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->decimal('price', 10, 2);
            $table->integer('stock_quantity')->default(0);
            $table->integer('reserved_stock')->default(0);
            $table->boolean('is_flash_sale')->default(false);
            $table->decimal('flash_sale_price', 10, 2)->nullable();
            $table->timestamp('flash_sale_ends_at')->nullable();
            $table->timestamps();
            
            $table->index(['is_flash_sale', 'flash_sale_ends_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
}