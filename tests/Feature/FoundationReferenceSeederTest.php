<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use Database\Seeders\FoundationReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationReferenceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_seeding_preserves_editorial_page_state_and_public_content(): void
    {
        $this->seed(FoundationReferenceSeeder::class);

        $faq = Page::where('route_key', 'faq')->sole();
        $faq->update(['status' => PageStatus::Published]);
        $translation = PageTranslation::factory()->for($faq)->create([
            'locale' => 'en',
            'title' => 'Synthetic published FAQ',
        ]);
        $contact = Page::where('route_key', 'contact')->sole();
        $contact->update(['status' => PageStatus::Archived]);
        Page::where('route_key', 'terms')->sole()->delete();

        $this->seed(FoundationReferenceSeeder::class);

        $this->assertSame(PageStatus::Published, $faq->refresh()->status);
        $this->assertSame($translation->id, $faq->translations()->sole()->id);
        $this->assertSame(PageStatus::Archived, $contact->refresh()->status);
        $this->assertSame(PageStatus::Draft, Page::where('route_key', 'terms')->sole()->status);
        $this->get('/faq')->assertOk()->assertSee('Synthetic published FAQ');
        $this->get('/contact')->assertNotFound();
    }
}
