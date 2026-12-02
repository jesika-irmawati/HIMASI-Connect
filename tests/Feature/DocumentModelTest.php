<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class DocumentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_uses_expected_table_fillable_and_casts(): void
    {
        $user = $this->createUser();
        $activity = $this->createActivity();

        $document = Document::create([
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'title' => 'Proposal Kegiatan',
            'type' => 'Proposal',
            'description' => 'Proposal kegiatan tahunan HIMASI.',
            'file_path' => 'documents/private/proposal-kegiatan.pdf',
            'file_name' => 'proposal-kegiatan.pdf',
            'file_mime' => 'application/pdf',
            'file_size' => '204800',
        ]);

        $this->assertSame('documents', $document->getTable());
        $this->assertIsInt($document->file_size);
        $this->assertSame(204800, $document->file_size);
        $this->assertSame('documents/private/proposal-kegiatan.pdf', $document->file_path);
        $this->assertTrue($document->user->is($user));
        $this->assertTrue($document->activity->is($activity));
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'title' => 'Proposal Kegiatan',
            'type' => 'Proposal',
            'description' => 'Proposal kegiatan tahunan HIMASI.',
            'file_path' => 'documents/private/proposal-kegiatan.pdf',
            'file_name' => 'proposal-kegiatan.pdf',
            'file_mime' => 'application/pdf',
        ]);
    }

    public function test_document_defaults_to_umum_type_and_nullable_fields(): void
    {
        $document = $this->createDocument();

        $this->assertSame('Umum', $document->type);
        $this->assertNull($document->activity_id);
        $this->assertNull($document->description);
        $this->assertNull($document->file_mime);
        $this->assertNull($document->file_size);
        $this->assertNull($document->activity);
        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'type' => 'Umum',
            'activity_id' => null,
            'description' => null,
            'file_mime' => null,
            'file_size' => null,
        ]);
    }

    public function test_user_has_many_documents(): void
    {
        $user = $this->createUser();
        $first = $this->createDocument($user);
        $second = $this->createDocument($user);
        $this->createDocument();

        $this->assertSame(2, $user->documents()->count());
        $this->assertTrue($user->documents->contains($first));
        $this->assertTrue($user->documents->contains($second));
    }

    public function test_activity_has_many_documents(): void
    {
        $user = $this->createUser();
        $activity = $this->createActivity();
        $first = $this->createDocument($user, $activity);
        $second = $this->createDocument($user, $activity);

        $this->assertSame(2, $activity->documents()->count());
        $this->assertTrue($activity->documents->contains($first));
        $this->assertTrue($activity->documents->contains($second));
    }

    public function test_document_type_scope_filters_and_ignores_empty_value(): void
    {
        $proposal = $this->createDocument(attributes: ['type' => 'Proposal']);
        $report = $this->createDocument(attributes: ['type' => 'Laporan']);
        $general = $this->createDocument(attributes: ['type' => 'Umum']);

        $this->assertSame([$proposal->id], Document::type('Proposal')->pluck('id')->all());
        $this->assertSame([$report->id], Document::type('Laporan')->pluck('id')->all());
        $this->assertSame(3, Document::type(null)->count());
        $this->assertSame(3, Document::type('   ')->count());
        $this->assertSame(
            [$proposal->id, $report->id, $general->id],
            Document::type(null)->orderBy('id')->pluck('id')->all()
        );
    }

    public function test_document_search_scope_matches_title_description_and_file_name(): void
    {
        $titleMatch = $this->createDocument(attributes: [
            'title' => 'Proposal Kegiatan',
            'description' => 'Rencana kegiatan tahunan.',
            'file_name' => 'proposal-kegiatan.pdf',
        ]);
        $descriptionMatch = $this->createDocument(attributes: [
            'title' => 'Laporan Akhir',
            'description' => 'Laporan keuangan semester ganjil.',
            'file_name' => 'laporan-akhir.pdf',
        ]);
        $fileNameMatch = $this->createDocument(attributes: [
            'title' => 'Dokumen Rapat',
            'description' => 'Dokumen pendukung rapat.',
            'file_name' => 'notulen-rapat.pdf',
        ]);
        $this->createDocument(attributes: [
            'title' => 'Dokumen Lain',
            'description' => 'Tidak relevan dengan pencarian.',
            'file_name' => 'lain.pdf',
        ]);

        $this->assertSame([$titleMatch->id], Document::search('Proposal')->pluck('id')->all());
        $this->assertSame([$descriptionMatch->id], Document::search('keuangan')->pluck('id')->all());
        $this->assertSame([$fileNameMatch->id], Document::search('notulen')->pluck('id')->all());
        $this->assertSame(4, Document::search(null)->count());
        $this->assertSame(4, Document::search('   ')->count());
    }

    public function test_document_declares_relations(): void
    {
        $relations = [
            'user' => BelongsTo::class,
            'activity' => BelongsTo::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Document::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_deleting_activity_keeps_document_and_clears_reference(): void
    {
        $user = $this->createUser();
        $activity = $this->createActivity();
        $document = $this->createDocument($user, $activity);

        $activity->delete();

        $document->refresh();

        $this->assertNull($document->activity_id);
        $this->assertNull($document->activity);
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Pengunggah Dokumen',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ]);
    }

    private function createActivity(): Activity
    {
        return Activity::create([
            'voting_id' => null,
            'title' => 'Kegiatan Uji',
            'type' => 'Rapat',
            'description' => 'Deskripsi kegiatan uji.',
            'starts_at' => now()->addDays(3),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ]);
    }

    private function createDocument(
        ?User $user = null,
        ?Activity $activity = null,
        array $attributes = []
    ): Document {
        $user ??= $this->createUser();

        return Document::create(array_merge([
            'user_id' => $user->id,
            'activity_id' => $activity?->id,
            'title' => 'Dokumen Uji',
            'description' => null,
            'file_path' => 'documents/private/dokumen-uji.pdf',
            'file_name' => 'dokumen-uji.pdf',
            'file_mime' => null,
            'file_size' => null,
        ], $attributes));
    }
}
