<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Event $event;
    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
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

        $this->transaction = Transaction::create([
            'user_id' => $this->user->id,
            'order_id' => 'TRX-9999',
            'total_amount' => 200000,
            'status' => 'pending',
        ]);

        // Generate 2 tickets linked to transaction
        Ticket::create([
            'transaction_id' => $this->transaction->id,
            'event_id' => $this->event->id,
            'ticket_code' => 'TIX-A123',
        ]);
        Ticket::create([
            'transaction_id' => $this->transaction->id,
            'event_id' => $this->event->id,
            'ticket_code' => 'TIX-B123',
        ]);
    }

    private function generateSignatureKey($orderId, $statusCode, $grossAmount): string
    {
        $serverKey = env('MIDTRANS_SERVER_KEY');
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    public function test_webhook_fails_with_invalid_signature(): void
    {
        $response = $this->postJson('/midtrans/callback', [
            'order_id' => 'TRX-9999',
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'signature_key' => 'invalid-signature-key',
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(403);
        $this->assertEquals('pending', $this->transaction->fresh()->status);
    }

    public function test_webhook_updates_status_to_paid_on_settlement(): void
    {
        $signature = $this->generateSignatureKey('TRX-9999', '200', '200000.00');

        $response = $this->postJson('/midtrans/callback', [
            'order_id' => 'TRX-9999',
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Webhook success']);
        $this->assertEquals('paid', $this->transaction->fresh()->status);

        // Tickets must remain valid and not be deleted
        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_webhook_restocks_and_deletes_tickets_on_expire(): void
    {
        $signature = $this->generateSignatureKey('TRX-9999', '200', '200000.00');

        $response = $this->postJson('/midtrans/callback', [
            'order_id' => 'TRX-9999',
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'signature_key' => $signature,
            'transaction_status' => 'expire',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Webhook success']);
        $this->assertEquals('expired', $this->transaction->fresh()->status);

        // Check if stock has been restored to 12 (10 original + 2 returned)
        $this->assertEquals(12, $this->event->fresh()->stock);

        // Check if tickets have been deleted
        $this->assertDatabaseMissing('tickets', [
            'transaction_id' => $this->transaction->id,
        ]);
    }

    public function test_webhook_ignores_already_processed_transactions(): void
    {
        $this->transaction->update(['status' => 'paid']);

        $signature = $this->generateSignatureKey('TRX-9999', '200', '200000.00');

        $response = $this->postJson('/midtrans/callback', [
            'order_id' => 'TRX-9999',
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['message' => 'Transaction already processed']);
    }
}
