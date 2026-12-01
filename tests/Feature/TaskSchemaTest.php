<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaskSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('tasks', [
            'id',
            'activity_id',
            'user_id',
            'title',
            'description',
            'start_date',
            'due_date',
            'status',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('tasks', 'activity_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('tasks', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('tasks', 'title', ['varchar']);
        $this->assertColumnTypeIs('tasks', 'description', ['text']);
        $this->assertColumnTypeIs('tasks', 'start_date', ['date']);
        $this->assertColumnTypeIs('tasks', 'due_date', ['date']);
        $this->assertColumnTypeIs('tasks', 'status', ['varchar', 'enum']);

        $this->assertFalse($this->column('tasks', 'activity_id')['nullable']);
        $this->assertFalse($this->column('tasks', 'user_id')['nullable']);
        $this->assertFalse($this->column('tasks', 'title')['nullable']);
        $this->assertFalse($this->column('tasks', 'status')['nullable']);

        $this->assertTrue($this->column('tasks', 'description')['nullable']);
        $this->assertTrue($this->column('tasks', 'start_date')['nullable']);
        $this->assertTrue($this->column('tasks', 'due_date')['nullable']);

        $this->assertHasIndex('tasks', ['status']);
        $this->assertForeignKey('tasks', 'activity_id', 'activities', 'cascade');
        $this->assertForeignKey('tasks', 'user_id', 'users', 'restrict');
    }

    public function test_task_defaults_and_status_values_are_valid(): void
    {
        $taskId = $this->createTask($this->createActivity());

        $task = DB::table('tasks')->find($taskId);

        $this->assertSame('todo', $task->status);
        $this->assertSame('Tugas Uji', $task->title);
        $this->assertNull($task->description);

        foreach (['todo', 'in_progress', 'done', 'cancelled'] as $status) {
            DB::table('tasks')->where('id', $taskId)->update(['status' => $status]);
            $this->assertSame($status, DB::table('tasks')->where('id', $taskId)->value('status'));
        }

        $this->expectException(QueryException::class);
        DB::table('tasks')->where('id', $taskId)->update(['status' => 'pending']);
    }

    public function test_deleting_activity_cascades_its_tasks(): void
    {
        $activityId = $this->createActivity();
        $taskIds = [
            $this->createTask($activityId),
            $this->createTask($activityId),
        ];

        DB::table('activities')->where('id', $activityId)->delete();

        $this->assertDatabaseMissing('activities', ['id' => $activityId]);

        foreach ($taskIds as $taskId) {
            $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
        }
    }

    public function test_user_with_task_cannot_be_deleted(): void
    {
        $userId = $this->createUser();
        $activityId = $this->createActivity();
        $taskId = $this->createTask($activityId, $userId);

        try {
            DB::table('users')->where('id', $userId)->delete();
            $this->fail('User yang memiliki tugas seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('tasks', ['id' => $taskId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $invalidRows = [
            [
                'activity_id' => 999999,
                'user_id' => $this->createUser(),
                'title' => 'Tugas tanpa kegiatan',
            ],
            [
                'activity_id' => $this->createActivity(),
                'user_id' => 999999,
                'title' => 'Tugas tanpa pengguna',
            ],
        ];

        foreach ($invalidRows as $row) {
            try {
                DB::table('tasks')->insert($row + [
                    'status' => 'todo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Foreign key pada tabel tasks seharusnya menolak data tidak valid.');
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
            'name' => 'Uji Tugas',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createActivity(): int
    {
        return DB::table('activities')->insertGetId([
            'title' => 'Kegiatan Tugas Uji',
            'description' => 'Deskripsi kegiatan untuk pengujian tugas.',
            'starts_at' => now(),
            'status' => 'upcoming',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTask(int $activityId, ?int $userId = null, array $attributes = []): int
    {
        if ($userId === null) {
            $userId = $this->createUser();
        }

        return DB::table('tasks')->insertGetId(array_merge([
            'activity_id' => $activityId,
            'user_id' => $userId,
            'title' => 'Tugas Uji',
            'status' => 'todo',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
