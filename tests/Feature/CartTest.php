<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $admin;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Music',
            'description' => 'Music events',
        ]);

        $this->event = Event::create([
            'category_id' => $category->id,
            'title' => 'Concert',
            'description' => 'Fun concert.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);
    }

    public function test_guest_cannot_add_to_cart(): void
    {
        $response = $this->post(route('user.cart.store', $this->event->id), [
            'qty' => 2,
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_user_can_add_to_cart_within_stock(): void
    {
        $response = $this->actingAs($this->user)->post(route('user.cart.store', $this->event->id), [
            'qty' => 2,
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('carts', [
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'qty' => 2,
        ]);
    }

    public function test_user_cannot_add_to_cart_exceeding_stock(): void
    {
        $response = $this->actingAs($this->user)->post(route('user.cart.store', $this->event->id), [
            'qty' => 11, // stock is 10
        ]);

        $response->assertSessionHasErrors('qty');
        $this->assertDatabaseMissing('carts', [
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
        ]);
    }

    public function test_cumulative_cart_qty_exceeding_stock_fails(): void
    {
        // First add 6 tickets (valid)
        $this->actingAs($this->user)->post(route('user.cart.store', $this->event->id), [
            'qty' => 6,
        ]);

        // Attempting to add 5 more (total 11) should fail
        $response = $this->actingAs($this->user)->post(route('user.cart.store', $this->event->id), [
            'qty' => 5,
        ]);

        $response->assertSessionHasErrors('qty');
        $this->assertDatabaseHas('carts', [
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'qty' => 6, // Remains 6, not updated to 11
        ]);
    }

    public function test_admin_cannot_add_to_cart(): void
    {
        // Route role middleware should protect/abort
        $response = $this->actingAs($this->admin)->post(route('user.cart.store', $this->event->id), [
            'qty' => 2,
        ]);

        $response->assertStatus(403);
    }
}
