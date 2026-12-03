<?php

namespace Tests\Feature\Schema;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_tables_exist(): void
    {
        $tables = [
            'users', 'seller_profiles', 'cities', 'categories', 'trips', 'products', 'product_images',
            'pickup_points', 'trip_pickup_points', 'addresses', 'cart_items', 'orders', 'order_items',
            'order_status_histories', 'order_sequences', 'payments', 'shipments', 'reviews', 'review_photos',
            'review_helpfuls', 'conversations', 'conversation_participants', 'messages', 'blocks', 'follows',
            'city_subscriptions', 'bookmarks', 'notifications', 'reports', 'disputes', 'banned_words',
            'settings', 'audit_logs', 'login_attempts', 'webhook_logs', 'custom_requests', 'buyer_ratings',
            'jobs', 'sessions', 'cache',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} belum ada");
        }
    }

    public function test_money_columns_are_integers(): void
    {
        $money = [
            'orders' => ['subtotal_estimated', 'fee_total', 'shipping_cost', 'adjustment_total', 'grand_total'],
            'products' => ['estimated_price', 'jastip_fee'],
            'order_items' => ['estimated_price', 'jastip_fee'],
            'payments' => ['amount'],
            'shipments' => ['shipping_cost'],
        ];

        foreach ($money as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertContains(
                    Schema::getColumnType($table, $column),
                    ['bigint', 'int', 'integer'],
                    "{$table}.{$column} harus integer rupiah"
                );
            }
        }
    }

    public function test_filter_indexes_exist(): void
    {
        $this->assertTrue(Schema::hasIndex('orders', ['buyer_id', 'status']));
        $this->assertTrue(Schema::hasIndex('orders', ['seller_id', 'status']));
        $this->assertTrue(Schema::hasIndex('trips', ['status', 'destination_city_id', 'close_order_at']));
        $this->assertTrue(Schema::hasIndex('messages', ['conversation_id', 'id']));
        $this->assertTrue(Schema::hasIndex('reviews', ['order_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('notifications', ['notifiable_type', 'notifiable_id', 'read_at']));
    }

    public function test_user_security_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'phone', 'role', 'status', 'suspended_until', 'suspension_reason',
            'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'anonymized_at',
        ]));
        $this->assertTrue(Schema::hasColumns('shipments', ['pickup_code_hash', 'pickup_code_nonce', 'pickup_code_attempts', 'pickup_locked_at']));
    }
}
