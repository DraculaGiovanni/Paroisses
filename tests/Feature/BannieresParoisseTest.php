<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BannieresParoisseTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $cure;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->paroisse = Paroisse::factory()->create(['banniere_path' => null]);
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
    }

    private function image(string $nom = 'photo.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nom, 1600, 700);
    }

    public function test_admin_adds_several_banners_at_once(): void
    {
        $this->actingAs($this->cure)
            ->post(route('admin.paroisse.bannieres.store'), ['images' => [$this->image('a.jpg'), $this->image('b.png')]])
            ->assertSessionHasNoErrors();

        $bannieres = $this->paroisse->fresh()->bannieres;
        $this->assertCount(2, $bannieres);
        $this->assertSame(50, $bannieres[0]['position']);
        Storage::disk('public')->assertExists($bannieres[0]['chemin']);
    }

    public function test_the_number_of_extra_banners_is_limited(): void
    {
        $this->actingAs($this->cure)->post(route('admin.paroisse.bannieres.store'), [
            'images' => array_map(fn () => $this->image(), range(1, 5)),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->cure)
            ->post(route('admin.paroisse.bannieres.store'), ['images' => [$this->image()]])
            ->assertSessionHasErrors('images');

        $this->assertCount(5, $this->paroisse->fresh()->bannieres);
    }

    public function test_only_images_are_accepted(): void
    {
        $this->actingAs($this->cure)
            ->post(route('admin.paroisse.bannieres.store'), ['images' => [UploadedFile::fake()->create('script.php', 5, 'text/x-php')]])
            ->assertSessionHasErrors('images.0');

        $this->assertEmpty($this->paroisse->fresh()->bannieres ?? []);
    }

    public function test_admin_sets_the_framing_and_deletes_a_banner(): void
    {
        $this->actingAs($this->cure)->post(route('admin.paroisse.bannieres.store'), ['images' => [$this->image()]]);
        $banniere = $this->paroisse->fresh()->bannieres[0];

        $this->actingAs($this->cure)
            ->patch(route('admin.paroisse.bannieres.update', $banniere['id']), ['position' => 20])
            ->assertSessionHasNoErrors();
        $this->assertSame(20, $this->paroisse->fresh()->bannieres[0]['position']);

        $this->actingAs($this->cure)
            ->patch(route('admin.paroisse.bannieres.update', $banniere['id']), ['position' => 150])
            ->assertSessionHasErrors('position');

        $this->actingAs($this->cure)->delete(route('admin.paroisse.bannieres.destroy', $banniere['id']))->assertSessionHasNoErrors();
        $this->assertEmpty($this->paroisse->fresh()->bannieres);
        Storage::disk('public')->assertMissing($banniere['chemin']);
    }

    public function test_the_main_banner_framing_is_saved_with_the_settings(): void
    {
        $this->actingAs($this->cure)->put(route('admin.paroisse.update'), [
            'nom' => $this->paroisse->nom,
            'banniere_position' => 30,
        ])->assertSessionHasNoErrors();

        $this->assertSame(30, $this->paroisse->fresh()->banniere_position);
    }

    public function test_banners_are_isolated_between_parishes_and_reserved_to_the_admin(): void
    {
        $autre = Paroisse::factory()->create();
        $autre->update(['bannieres' => [['id' => 'abc', 'chemin' => 'x.jpg', 'position' => 50]]]);

        $this->actingAs($this->cure)->delete(route('admin.paroisse.bannieres.destroy', 'abc'))->assertNotFound();
        $this->assertCount(1, $autre->fresh()->bannieres);

        $secretaire = User::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $this->actingAs($secretaire)
            ->post(route('admin.paroisse.bannieres.store'), ['images' => [$this->image()]])
            ->assertForbidden();
    }

    public function test_the_public_page_lists_the_main_banner_first_then_the_others_with_framing(): void
    {
        $this->paroisse->update([
            'banniere_path' => 'paroisses/1/banniere.jpg',
            'banniere_position' => 10,
            'bannieres' => [['id' => 'abc', 'chemin' => 'paroisses/1/bannieres/abc.jpg', 'position' => 80]],
        ]);

        $this->get(route('paroisse.show', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('paroisse.bannieres', 2)
                ->where('paroisse.bannieres.0.position', 10)
                ->where('paroisse.bannieres.1.position', 80));
    }

    public function test_the_public_page_has_no_banners_by_default(): void
    {
        $this->get(route('paroisse.show', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('paroisse.bannieres', 0));
    }

    public function test_the_admin_controls_the_automatic_scrolling_from_the_settings(): void
    {
        $this->get(route('paroisse.show', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('paroisse.bannieres_defilement', true)
                ->where('paroisse.bannieres_intervalle', 6));

        $this->actingAs($this->cure)->put(route('admin.paroisse.update'), [
            'nom' => $this->paroisse->nom,
            'bannieres_defilement' => false,
            'bannieres_intervalle' => 10,
        ])->assertSessionHasNoErrors();

        auth()->logout();
        $this->get(route('paroisse.show', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('paroisse.bannieres_defilement', false)
                ->where('paroisse.bannieres_intervalle', 10));
    }

    public function test_the_scrolling_duration_must_be_one_of_the_offered_values(): void
    {
        $this->actingAs($this->cure)->put(route('admin.paroisse.update'), [
            'nom' => $this->paroisse->nom,
            'bannieres_intervalle' => 7,
        ])->assertSessionHasErrors('bannieres_intervalle');
    }
}
