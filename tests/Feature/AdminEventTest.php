<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEventTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->user = User::create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->category = Category::create([
            'name' => 'Music',
            'description' => 'Music events',
        ]);
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.events.index'))->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_admin_routes(): void
    {
        $this->actingAs($this->user)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($this->user)->get(route('admin.events.index'))->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
    }

    public function test_admin_can_view_event_index(): void
    {
        $event = Event::create([
            'category_id' => $this->category->id,
            'title' => 'Concert',
            'description' => 'Fun concert.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.events.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.events.index');
        $response->assertSee('Concert');
    }

    public function test_admin_can_view_create_event_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.events.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.events.create');
    }

    public function test_admin_can_store_new_event(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('poster.jpg');

        $response = $this->actingAs($this->admin)->post(route('admin.events.store'), [
            'category_id' => $this->category->id,
            'title' => 'New Awesome Event',
            'description' => 'A very fun event.',
            'location' => 'Bandung',
            'event_date' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'price' => 150000,
            'stock' => 50,
            'image' => $file,
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('events', [
            'title' => 'New Awesome Event',
            'location' => 'Bandung',
            'price' => 150000,
            'stock' => 50,
        ]);
    }

    public function test_admin_can_view_edit_event_form(): void
    {
        $event = Event::create([
            'category_id' => $this->category->id,
            'title' => 'Concert to Edit',
            'description' => 'Fun concert.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.events.edit', $event->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.events.edit');
    }

    public function test_admin_can_update_event(): void
    {
        $event = Event::create([
            'category_id' => $this->category->id,
            'title' => 'Old Concert',
            'description' => 'Fun concert.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.events.update', $event->id), [
            'category_id' => $this->category->id,
            'title' => 'Updated Concert',
            'description' => 'New description.',
            'location' => 'Surabaya',
            'event_date' => now()->addDays(6)->format('Y-m-d H:i:s'),
            'price' => 120000,
            'stock' => 20,
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Concert',
            'location' => 'Surabaya',
            'price' => 120000,
            'stock' => 20,
        ]);
    }
}
