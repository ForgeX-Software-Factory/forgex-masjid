<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithMosques;
use Tests\TestCase;

class PublicMosqueDirectoryTest extends TestCase
{
    use InteractsWithMosques;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config(['services.mosque_links.base_url' => 'https://masjid.test/m']);
    }

    public function test_directory_lists_only_active_mosques_with_pagination_shape(): void
    {
        $active = $this->mosque('Al Noor', 'active', ['city' => 'Riyadh']);
        $this->mosque('Pending Mosque', 'pending');
        $this->mosque('Suspended Mosque', 'suspended');
        $this->mosque('Archived Mosque', 'archived');

        $this->getJson('/api/v1/mosques')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.share_url', 'https://masjid.test/m/'.$active->slug)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total'], 'links'])
            ->assertJsonMissingPath('data.0.status')
            ->assertJsonMissingPath('data.0.created_by');
    }

    public function test_directory_supports_search_city_filter_and_page_size(): void
    {
        $this->mosque('Al Noor', 'active', ['city' => 'Riyadh']);
        $this->mosque('Al Rahma', 'active', ['city' => 'Jeddah']);
        $this->mosque('مسجد النور', 'active', ['city' => 'Riyadh']);

        $this->getJson('/api/v1/mosques?search=rahma')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Al Rahma');

        $this->getJson('/api/v1/mosques?search='.urlencode('النور'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'مسجد النور');

        $this->getJson('/api/v1/mosques?city=Riyadh')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/mosques?per_page=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_invalid_query_parameters_return_the_stable_error_shape(): void
    {
        $this->getJson('/api/v1/mosques?per_page=500&page=0')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['per_page', 'page']]]);
    }

    public function test_public_profile_is_available_by_slug_for_active_mosques_only(): void
    {
        $active = $this->mosque('Al Noor', 'active', ['timezone' => 'Asia/Riyadh', 'latitude' => 24.7136, 'longitude' => 46.6753]);
        $pending = $this->mosque('Hidden', 'pending');

        $this->getJson('/api/v1/mosques/'.$active->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $active->slug)
            ->assertJsonPath('data.timezone', 'Asia/Riyadh')
            ->assertJsonPath('data.latitude', 24.7136);

        $this->getJson('/api/v1/mosques/'.$pending->slug)
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->getJson('/api/v1/mosques/does-not-exist')->assertNotFound();
    }

    public function test_public_profile_never_exposes_staff_data(): void
    {
        $mosque = $this->mosque('Staffed');
        $this->membership($this->profile('Secret Staff'), $mosque, 'mosque_admin');

        $response = $this->getJson('/api/v1/mosques/'.$mosque->slug)->assertOk();

        $this->assertStringNotContainsString('Secret Staff', $response->getContent());
        $response->assertJsonMissingPath('data.memberships');
    }

    public function test_share_url_is_null_when_no_link_base_is_configured(): void
    {
        config(['services.mosque_links.base_url' => null]);
        $mosque = $this->mosque('No Link');

        $this->getJson('/api/v1/mosques/'.$mosque->slug)
            ->assertOk()
            ->assertJsonPath('data.share_url', null);
    }
}
