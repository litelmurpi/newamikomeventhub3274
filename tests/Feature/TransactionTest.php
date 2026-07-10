<?php

namespace Midtrans;

// Define MT_Tests so that ApiRequestor uses it to stub out real HTTP requests.
if (!class_exists('Midtrans\MT_Tests')) {
    class MT_Tests
    {
        public static $stubHttp = false;
        public static $stubHttpResponse;
        public static $stubHttpStatus;
        public static $lastHttpRequest;
    }
}

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $otherUser;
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

        $this->otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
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

    public function test_dashboard_displays_user_carts_and_transactions(): void
    {
        Cart::create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'qty' => 3,
        ]);

        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'order_id' => 'TRX-12345',
            'total_amount' => 300000,
            'status' => 'pending',
            'snap_token' => 'mock-token',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.dashboard'));

        $response->assertStatus(200);
        $response->assertViewIs('user.dashboard');
        $response->assertSee('Concert');
        $response->assertSee('TRX-12345');
    }

    public function test_checkout_fails_if_cart_is_empty(): void
    {
        $response = $this->actingAs($this->user)->post(route('user.checkout'));

        $response->assertSessionHasErrors('pesan');
    }

    public function test_checkout_processes_payment_decrements_stock_and_creates_tickets(): void
    {
        Cart::create([
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'qty' => 2,
        ]);

        // Enable MT_Tests stubbing
        \Midtrans\MT_Tests::$stubHttp = true;
        \Midtrans\MT_Tests::$stubHttpResponse = json_encode([
            'token' => 'mock-snap-token-9999',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/mock-snap-token-9999'
        ]);

        $response = $this->actingAs($this->user)->post(route('user.checkout'));

        $response->assertRedirect(route('user.dashboard'));
        $response->assertSessionHas('snap_token', 'mock-snap-token-9999');

        // Check stock was decremented (10 - 2 = 8)
        $this->assertEquals(8, $this->event->fresh()->stock);

        // Check transaction was created
        $transaction = Transaction::where('user_id', $this->user->id)->first();
        $this->assertNotNull($transaction);
        $this->assertEquals(200000, $transaction->total_amount);
        $this->assertEquals('pending', $transaction->status);
        $this->assertEquals('mock-snap-token-9999', $transaction->snap_token);

        // Check tickets were created
        $ticketsCount = Ticket::where('transaction_id', $transaction->id)->count();
        $this->assertEquals(2, $ticketsCount);

        // Check cart is empty
        $this->assertDatabaseMissing('carts', [
            'user_id' => $this->user->id,
        ]);
    }

    public function test_show_ticket_displays_ticket_for_owner(): void
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'order_id' => 'TRX-12345',
            'total_amount' => 100000,
            'status' => 'paid',
        ]);

        $ticket = Ticket::create([
            'transaction_id' => $transaction->id,
            'event_id' => $this->event->id,
            'ticket_code' => 'TIX-ABCDE',
        ]);

        $response = $this->actingAs($this->user)->get(route('user.ticket.show', $ticket->id));

        $response->assertStatus(200);
        $response->assertViewIs('user.ticket');
        $response->assertSee('TIX-ABCDE');
    }

    public function test_show_ticket_denies_access_for_non_owner(): void
    {
        $transaction = Transaction::create([
            'user_id' => $this->user->id,
            'order_id' => 'TRX-12345',
            'total_amount' => 100000,
            'status' => 'paid',
        ]);

        $ticket = Ticket::create([
            'transaction_id' => $transaction->id,
            'event_id' => $this->event->id,
            'ticket_code' => 'TIX-ABCDE',
        ]);

        // Attempt accessing with different user
        $response = $this->actingAs($this->otherUser)->get(route('user.ticket.show', $ticket->id));

        $response->assertStatus(404); // uses findOrFail with scope check
    }
}
