<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ForumSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_discussions_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('discussions', [
            'id',
            'user_id',
            'title',
            'description',
            'category',
            'status',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('discussions', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('discussions', 'title', ['varchar']);
        $this->assertColumnTypeIs('discussions', 'description', ['text']);
        $this->assertColumnTypeIs('discussions', 'category', ['varchar']);
        $this->assertColumnTypeIs('discussions', 'status', ['varchar', 'enum']);
        $this->assertColumnTypeIs('discussions', 'created_at', ['datetime', 'timestamp']);

        foreach (['user_id', 'title', 'description', 'category', 'status'] as $column) {
            $this->assertFalse(
                $this->column('discussions', $column)['nullable'],
                "Kolom discussions.{$column} tidak boleh nullable."
            );
        }

        $this->assertHasIndex('discussions', ['category']);
        $this->assertHasIndex('discussions', ['status']);
        $this->assertHasIndex('discussions', ['user_id', 'created_at']);
        $this->assertForeignKey('discussions', 'user_id', 'users', 'restrict');
    }

    public function test_discussion_defaults_and_status_values_are_valid(): void
    {
        $discussionId = $this->createDiscussion($this->createUser());

        $discussion = DB::table('discussions')->find($discussionId);

        $this->assertSame('Umum', $discussion->category);
        $this->assertSame('open', $discussion->status);
        $this->assertNotNull($discussion->created_at);

        DB::table('discussions')->where('id', $discussionId)->update(['status' => 'closed']);
        $this->assertSame('closed', DB::table('discussions')->where('id', $discussionId)->value('status'));

        $this->expectException(QueryException::class);
        DB::table('discussions')->where('id', $discussionId)->update(['status' => 'archived']);
    }

    public function test_messages_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('messages', [
            'id',
            'discussion_id',
            'user_id',
            'body',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('messages', 'discussion_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('messages', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('messages', 'body', ['text']);
        $this->assertColumnTypeIs('messages', 'created_at', ['datetime', 'timestamp']);

        foreach (['discussion_id', 'user_id', 'body'] as $column) {
            $this->assertFalse(
                $this->column('messages', $column)['nullable'],
                "Kolom messages.{$column} tidak boleh nullable."
            );
        }

        $this->assertHasIndex('messages', ['discussion_id', 'created_at']);
        $this->assertHasIndex('messages', ['user_id', 'created_at']);
        $this->assertForeignKey('messages', 'discussion_id', 'discussions', 'cascade');
        $this->assertForeignKey('messages', 'user_id', 'users', 'restrict');
    }

    public function test_deleting_discussion_cascades_its_messages(): void
    {
        $userId = $this->createUser();
        $discussionId = $this->createDiscussion($userId);
        $messageIds = [
            $this->createMessage($discussionId, $userId),
            $this->createMessage($discussionId, $userId),
        ];

        DB::table('discussions')->where('id', $discussionId)->delete();

        $this->assertDatabaseMissing('discussions', ['id' => $discussionId]);

        foreach ($messageIds as $messageId) {
            $this->assertDatabaseMissing('messages', ['id' => $messageId]);
        }
    }

    public function test_user_with_forum_content_cannot_be_deleted(): void
    {
        $authorId = $this->createUser();
        $discussionId = $this->createDiscussion($authorId);
        $replierId = $this->createUser();
        $messageId = $this->createMessage($discussionId, $replierId);

        try {
            DB::table('users')->where('id', $authorId)->delete();
            $this->fail('User yang memiliki diskusi seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        try {
            DB::table('users')->where('id', $replierId)->delete();
            $this->fail('User yang memiliki pesan seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $authorId]);
        $this->assertDatabaseHas('users', ['id' => $replierId]);
        $this->assertDatabaseHas('messages', ['id' => $messageId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $userId = $this->createUser();
        $discussionId = $this->createDiscussion($userId);

        $invalidRows = [
            ['discussions', [
                'user_id' => 999999,
                'title' => 'Diskusi tanpa pengguna',
                'description' => 'Harus ditolak oleh foreign key.',
            ]],
            ['messages', [
                'discussion_id' => 999999,
                'user_id' => $userId,
                'body' => 'Pesan tanpa diskusi.',
            ]],
            ['messages', [
                'discussion_id' => $discussionId,
                'user_id' => 999999,
                'body' => 'Pesan tanpa pengguna.',
            ]],
        ];

        foreach ($invalidRows as [$table, $row]) {
            try {
                DB::table($table)->insert($row + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail("Foreign key pada tabel {$table} seharusnya menolak data tidak valid.");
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(array $attributes = []): int
    {
        return DB::table('users')->insertGetId(array_merge([
            'name' => 'Uji Forum',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDiscussion(int $userId, array $attributes = []): int
    {
        return DB::table('discussions')->insertGetId(array_merge([
            'user_id' => $userId,
            'title' => 'Diskusi Uji',
            'description' => 'Deskripsi diskusi untuk pengujian.',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createMessage(int $discussionId, int $userId, array $attributes = []): int
    {
        return DB::table('messages')->insertGetId(array_merge([
            'discussion_id' => $discussionId,
            'user_id' => $userId,
            'body' => 'Pesan untuk pengujian.',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
