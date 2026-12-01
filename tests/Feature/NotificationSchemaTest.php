<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('notifications', [
            'id',
            'user_id',
            'announcement_id',
            'type',
            'title',
            'content',
            'read_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('notifications', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('notifications', 'announcement_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('notifications', 'type', ['varchar', 'enum']);
        $this->assertColumnTypeIs('notifications', 'title', ['varchar']);
        $this->assertColumnTypeIs('notifications', 'content', ['text']);
        $this->assertColumnTypeIs('notifications', 'read_at', ['datetime', 'timestamp']);

        $this->assertFalse($this->column('notifications', 'user_id')['nullable']);
        $this->assertFalse($this->column('notifications', 'type')['nullable']);
        $this->assertFalse($this->column('notifications', 'title')['nullable']);
        $this->assertFalse($this->column('notifications', 'content')['nullable']);

        $this->assertTrue($this->column('notifications', 'announcement_id')['nullable']);
        $this->assertTrue($this->column('notifications', 'read_at')['nullable']);

        $this->assertHasIndex('notifications', ['type']);
        $this->assertHasIndex('notifications', ['read_at']);
        $this->assertHasIndex('notifications', ['user_id', 'read_at']);
        $this->assertHasIndex('notifications', ['user_id', 'created_at']);

        $this->assertForeignKey('notifications', 'user_id', 'users', 'restrict');
        $this->assertForeignKey('notifications', 'announcement_id', 'announcements', 'set null');
    }

    public function test_notification_defaults_and_type_values_are_valid(): void
    {
        $notificationId = $this->createNotification();

        $notification = DB::table('notifications')->find($notificationId);

        $this->assertSame('system', $notification->type);
        $this->assertSame('Notifikasi Uji', $notification->title);
        $this->assertSame('Isi notifikasi uji.', $notification->content);
        $this->assertNull($notification->read_at);

        foreach (['announcement', 'activity', 'voting', 'system'] as $type) {
            DB::table('notifications')->where('id', $notificationId)->update(['type' => $type]);
            $this->assertSame($type, DB::table('notifications')->where('id', $notificationId)->value('type'));
        }

        $this->expectException(QueryException::class);
        DB::table('notifications')->where('id', $notificationId)->update(['type' => 'task']);
    }

    public function test_deleting_announcement_keeps_notification_and_clears_its_reference(): void
    {
        $announcementId = $this->createAnnouncement();
        $notificationId = $this->createNotification($announcementId);

        DB::table('announcements')->where('id', $announcementId)->delete();

        $notification = DB::table('notifications')->find($notificationId);

        $this->assertNotNull($notification, 'Notifikasi harus tetap ada setelah pengumumannya dihapus.');
        $this->assertNull($notification->announcement_id);
    }

    public function test_user_with_notification_cannot_be_deleted(): void
    {
        $userId = $this->createUser();
        $notificationId = $this->createNotification(null, $userId);

        try {
            DB::table('users')->where('id', $userId)->delete();
            $this->fail('User yang memiliki notifikasi seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('notifications', ['id' => $notificationId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $invalidRows = [
            [
                'user_id' => 999999,
                'title' => 'Notifikasi tanpa pengguna',
                'content' => 'Harus ditolak oleh foreign key.',
            ],
            [
                'user_id' => $this->createUser(),
                'announcement_id' => 999999,
                'title' => 'Notifikasi tanpa pengumuman',
                'content' => 'Harus ditolak oleh foreign key.',
            ],
        ];

        foreach ($invalidRows as $row) {
            try {
                DB::table('notifications')->insert($row + [
                    'type' => 'system',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Foreign key pada tabel notifications seharusnya menolak data tidak valid.');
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
            'name' => 'Uji Notifikasi',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAnnouncement(): int
    {
        $userId = $this->createUser();

        return DB::table('announcements')->insertGetId([
            'user_id' => $userId,
            'title' => 'Pengumuman Notifikasi Uji',
            'content' => 'Isi pengumuman untuk pengujian notifikasi.',
            'category' => 'Umum',
            'is_important' => false,
            'status' => 'published',
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createNotification(?int $announcementId = null, ?int $userId = null, array $attributes = []): int
    {
        if ($userId === null) {
            $userId = $this->createUser();
        }

        return DB::table('notifications')->insertGetId(array_merge([
            'user_id' => $userId,
            'announcement_id' => $announcementId,
            'type' => 'system',
            'title' => 'Notifikasi Uji',
            'content' => 'Isi notifikasi uji.',
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
