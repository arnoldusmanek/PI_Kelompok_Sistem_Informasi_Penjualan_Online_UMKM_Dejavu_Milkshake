<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static int $seq = 0;

    protected function makeUser(string $role = 'customer', array $attrs = []): User
    {
        $n = ++self::$seq;

        return User::factory()->create($attrs + [
            'role' => $role,
            'email' => "{$role}{$n}@test.local",
            'phone' => '0812000' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'address' => 'Jl. Test No. ' . $n,
        ]);
    }

    protected function makeProduct(array $attrs = []): Product
    {
        $n = ++self::$seq;

        return Product::create($attrs + [
            'name' => "Produk {$n}", 'price' => 20000, 'stock' => 10, 'is_available' => true,
            'category_id' => Category::firstOrCreate(['name' => 'Umum'])->id,
        ]);
    }
}
