<?php

namespace Tests\Feature;

use App\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class BladeComponentsTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    public function test_confirm_modal_renders_form_cancel_and_confirm_actions(): void
    {
        $user = $this->createUserWithPermissions(['activity.view', 'activity.delete']);
        $activity = Activity::factory()->create();

        $response = $this->actingAs($user)
            ->withSession(['status' => 'Kegiatan berhasil dibuat.'])
            ->get(route('activities.index'));

        $response->assertOk()
            ->assertSee('data-bs-toggle="modal"', false)
            ->assertSee('data-bs-target="#delete-activity-'.$activity->id.'"', false)
            ->assertSee('id="delete-activity-'.$activity->id.'"', false)
            ->assertSee('aria-labelledby="delete-activity-'.$activity->id.'Label"', false)
            ->assertSee('action="'.route('activities.destroy', $activity).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('data-bs-dismiss="modal"', false)
            ->assertSee('Batal')
            ->assertSee('Hapus kegiatan ini? Tindakan ini tidak dapat dibatalkan.')
            ->assertSee('alert alert-success', false)
            ->assertDontSee('confirm(', false);
    }

    public function test_reusable_components_render_consistent_bootstrap_markup(): void
    {
        $badge = Blade::render('<x-badge tone="success" icon="bi-check2">Aktif</x-badge>');
        $alert = Blade::render('<x-alert type="danger" icon="bi-exclamation-triangle">Gagal</x-alert>');
        $empty = Blade::render('<x-empty-state icon="bi-inbox"><p>Belum ada data.</p></x-empty-state>');
        $stat = Blade::render('<x-stat-card label="Total" value="3" hint="Pengguna" icon="bi-people" tone="primary" />');
        $header = Blade::render('<x-page-header title="Contoh" badge="Modul" description="Ringkasan." />');

        $this->assertStringContainsString('badge text-bg-success', $badge);
        $this->assertStringContainsString('bi bi-check2', $badge);
        $this->assertStringContainsString('alert alert-danger', $alert);
        $this->assertStringContainsString('role="alert"', $alert);
        $this->assertStringContainsString('text-center py-4', $empty);
        $this->assertStringContainsString('Belum ada data.', $empty);
        $this->assertStringContainsString('card dashboard-stat-card h-100', $stat);
        $this->assertStringContainsString('display-6 fw-bold lh-1 mb-2', $stat);
        $this->assertStringContainsString('card dashboard-hero mb-4', $header);
        $this->assertStringNotContainsString('Beranda', $header);
    }

    public function test_no_view_uses_inline_confirm_dialogue(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertStringNotContainsString('confirm(', (string) file_get_contents($view->getPathname()));
        }
    }
}
