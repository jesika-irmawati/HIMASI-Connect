<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocumentSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_documents_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('documents', [
            'id',
            'user_id',
            'activity_id',
            'title',
            'type',
            'description',
            'file_path',
            'file_name',
            'file_mime',
            'file_size',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('documents', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('documents', 'activity_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('documents', 'title', ['varchar']);
        $this->assertColumnTypeIs('documents', 'type', ['varchar']);
        $this->assertColumnTypeIs('documents', 'description', ['text']);
        $this->assertColumnTypeIs('documents', 'file_path', ['varchar']);
        $this->assertColumnTypeIs('documents', 'file_name', ['varchar']);
        $this->assertColumnTypeIs('documents', 'file_mime', ['varchar']);
        $this->assertColumnTypeIs('documents', 'file_size', ['integer', 'bigint']);
        $this->assertColumnTypeIs('documents', 'created_at', ['datetime', 'timestamp']);

        $this->assertFalse($this->column('documents', 'user_id')['nullable']);
        $this->assertFalse($this->column('documents', 'title')['nullable']);
        $this->assertFalse($this->column('documents', 'type')['nullable']);
        $this->assertFalse($this->column('documents', 'file_path')['nullable']);
        $this->assertFalse($this->column('documents', 'file_name')['nullable']);

        $this->assertTrue($this->column('documents', 'activity_id')['nullable']);
        $this->assertTrue($this->column('documents', 'description')['nullable']);
        $this->assertTrue($this->column('documents', 'file_mime')['nullable']);
        $this->assertTrue($this->column('documents', 'file_size')['nullable']);

        $this->assertHasIndex('documents', ['type']);
        $this->assertHasIndex('documents', ['created_at']);
        $this->assertHasIndex('documents', ['user_id', 'created_at']);

        $this->assertForeignKey('documents', 'user_id', 'users', 'restrict');
        $this->assertForeignKey('documents', 'activity_id', 'activities', 'set null');
    }

    public function test_document_defaults_are_applied(): void
    {
        $documentId = $this->createDocument();

        $document = DB::table('documents')->find($documentId);

        $this->assertSame('Umum', $document->type);
        $this->assertSame('Dokumen Uji', $document->title);
        $this->assertSame('dokumen-uji.pdf', $document->file_name);
        $this->assertSame('/storage/dokumen-uji.pdf', $document->file_path);
        $this->assertNull($document->description);
        $this->assertNull($document->file_mime);
        $this->assertNull($document->file_size);
        $this->assertNotNull($document->created_at);
    }

    public function test_deleting_activity_keeps_document_and_clears_its_reference(): void
    {
        $activityId = $this->createActivity();
        $documentId = $this->createDocument($activityId);

        DB::table('activities')->where('id', $activityId)->delete();

        $document = DB::table('documents')->find($documentId);

        $this->assertNotNull($document, 'Dokumen harus tetap ada setelah kegiatannya dihapus.');
        $this->assertNull($document->activity_id);
    }

    public function test_user_with_document_cannot_be_deleted(): void
    {
        $userId = $this->createUser();
        $documentId = $this->createDocument(null, $userId);

        try {
            DB::table('users')->where('id', $userId)->delete();
            $this->fail('User yang memiliki dokumen seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('documents', ['id' => $documentId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $invalidRows = [
            [
                'user_id' => 999999,
                'title' => 'Dokumen tanpa pengguna',
                'file_path' => '/storage/tanpa-pengguna.pdf',
                'file_name' => 'tanpa-pengguna.pdf',
            ],
            [
                'user_id' => $this->createUser(),
                'activity_id' => 999999,
                'title' => 'Dokumen tanpa kegiatan',
                'file_path' => '/storage/tanpa-kegiatan.pdf',
                'file_name' => 'tanpa-kegiatan.pdf',
            ],
        ];

        foreach ($invalidRows as $row) {
            try {
                DB::table('documents')->insert($row + [
                    'type' => 'Umum',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Foreign key pada tabel documents seharusnya menolak data tidak valid.');
            } catch (QueryException $exception) {
                $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
            }
        }
    }

    /**
     * @param  array<int, string>  $expectedTypes
     */
    private function assertColumnTypeIs(string $table, string $column, array $expectedTypes): void
    {
        $this->assertContains(
            strtolower($this->column($table, $column)['type_name']),
            $expectedTypes,
            "Tipe kolom {$table}.{$column} tidak sesuai."
        );
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function assertHasIndex(string $table, array $columns): void
    {
        $index = collect(Schema::getIndexes($table))
            ->first(fn (array $index) => $index['columns'] === $columns);

        $this->assertNotNull($index, 'Index ('.implode(', ', $columns).") pada tabel {$table} tidak ditemukan.");
    }

    private function assertForeignKey(string $table, string $column, string $foreignTable, string $onDelete): void
    {
        $foreignKey = collect(Schema::getForeignKeys($table))
            ->first(fn (array $foreignKey) => $foreignKey['columns'] === [$column]);

        $this->assertNotNull($foreignKey, "Foreign key {$table}.{$column} tidak ditemukan.");
        $this->assertSame($foreignTable, $foreignKey['foreign_table']);
        $this->assertSame($onDelete, strtolower($foreignKey['on_delete']));
    }

    /**
     * @return array<string, mixed>
     */
    private function column(string $table, string $name): array
    {
        $column = collect(Schema::getColumns($table))->firstWhere('name', $name);

        $this->assertNotNull($column, "Kolom {$table}.{$name} tidak ditemukan.");

        return $column;
    }

    private function createUser(): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Uji Dokumen',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createActivity(): int
    {
        return DB::table('activities')->insertGetId([
            'title' => 'Kegiatan Dokumen Uji',
            'description' => 'Deskripsi kegiatan untuk pengujian dokumen.',
            'starts_at' => now(),
            'status' => 'upcoming',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDocument(?int $activityId = null, ?int $userId = null, array $attributes = []): int
    {
        if ($userId === null) {
            $userId = $this->createUser();
        }

        return DB::table('documents')->insertGetId(array_merge([
            'user_id' => $userId,
            'activity_id' => $activityId,
            'title' => 'Dokumen Uji',
            'type' => 'Umum',
            'description' => null,
            'file_path' => '/storage/dokumen-uji.pdf',
            'file_name' => 'dokumen-uji.pdf',
            'file_mime' => null,
            'file_size' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
