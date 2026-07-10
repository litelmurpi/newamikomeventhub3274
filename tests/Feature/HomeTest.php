<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_events_in_stock(): void
    {
        $category = Category::create([
            'name' => 'Music',
            'description' => 'Music events',
        ]);

        $inStockEvent = Event::create([
            'category_id' => $category->id,
            'title' => 'In Stock Concert',
            'description' => 'A concert with tickets.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $outOfStockEvent = Event::create([
            'category_id' => $category->id,
            'title' => 'Sold Out Show',
            'description' => 'No tickets left.',
            'location' => 'Bandung',
            'event_date' => now()->addDays(5),
            'price' => 50000,
            'stock' => 0,
        ]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertViewIs('home');
        $response->assertSee('In Stock Concert');
        $response->assertDontSee('Sold Out Show');
    }

    public function test_index_filters_by_search_query(): void
    {
        $category = Category::create(['name' => 'Music', 'description' => 'Music events']);

        Event::create([
            'category_id' => $category->id,
            'title' => 'Rock Fest',
            'description' => 'Rock music.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        Event::create([
            'category_id' => $category->id,
            'title' => 'Jazz Night',
            'description' => 'Jazz music.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->get(route('home', ['search' => 'Rock']));

        $response->assertStatus(200);
        $response->assertSee('Rock Fest');
        $response->assertDontSee('Jazz Night');
    }

    public function test_index_filters_by_category(): void
    {
        $cat1 = Category::create(['name' => 'Music', 'description' => 'Music']);
        $cat2 = Category::create(['name' => 'Seminar', 'description' => 'Seminar']);

        Event::create([
            'category_id' => $cat1->id,
            'title' => 'Rock Fest',
            'description' => 'Rock music.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        Event::create([
            'category_id' => $cat2->id,
            'title' => 'AI Seminar',
            'description' => 'Tech seminar.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->get(route('home', ['category' => $cat1->id]));

        $response->assertStatus(200);
        $response->assertSee('Rock Fest');
        $response->assertDontSee('AI Seminar');
    }

    public function test_index_filters_by_location(): void
    {
        $category = Category::create(['name' => 'Music', 'description' => 'Music']);

        Event::create([
            'category_id' => $category->id,
            'title' => 'Rock Fest',
            'description' => 'Rock music.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        Event::create([
            'category_id' => $category->id,
            'title' => 'Jazz Night',
            'description' => 'Jazz music.',
            'location' => 'Bandung',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->get(route('home', ['location' => 'Bandung']));

        $response->assertStatus(200);
        $response->assertSee('Jazz Night');
        $response->assertDontSee('Rock Fest');
    }

    public function test_show_displays_event_details(): void
    {
        $category = Category::create(['name' => 'Music', 'description' => 'Music']);
        $event = Event::create([
            'category_id' => $category->id,
            'title' => 'Rock Fest',
            'description' => 'Rock music concert.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(5),
            'price' => 100000,
            'stock' => 10,
        ]);

        $response = $this->get(route('event.show', $event->id));

        $response->assertStatus(200);
        $response->assertViewIs('event.show');
        $response->assertSee('Rock Fest');
        $response->assertSee('Rock music concert.');
    }

    public function test_show_returns_404_for_non_existent_event(): void
    {
        $response = $this->get(route('event.show', 9999));

        $response->assertStatus(404);
    }
}
