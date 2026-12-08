<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Discussion;
use App\Models\Document;
use App\Support\TextSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ReflectionClass;
use Tests\Concerns\InteractsWithPermissions;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use InteractsWithPermissions;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');
    }

    public function test_text_sanitizer_normalises_text_and_builds_safe_file_names(): void
    {
        $this->assertSame(
            "Baris satu\nBaris dua\nBaris tiga\tindentasi",
            TextSanitizer::clean("  Baris satu\r\nBaris dua\rBaris tiga\x00\x07\tindentasi  ")
        );

        // HTML is intentionally preserved; Blade escaping remains the XSS defence.
        $this->assertSame('<b>teks aman</b>', TextSanitizer::clean('<b>teks aman</b>'));

        $this->assertSame('laporan.pdf', TextSanitizer::fileName('../folder\\laporan.pdf'));
        $this->assertSame('dokumen', TextSanitizer::fileName("..\r\n"));
        $this->assertSame('laporanexe.pdf', TextSanitizer::fileName("laporan\u{202E}exe.pdf"));
        $this->assertStringNotContainsString('<', TextSanitizer::fileName('<script>alert(1)</script>.pdf'));

        $longName = TextSanitizer::fileName(str_repeat('a', 300).'.pdf');

        $this->assertLessThanOrEqual(255, mb_strlen($longName));
        $this->assertStringEndsWith('.pdf', $longName);
    }

    public function test_trim_strings_middleware_sanitizes_text_but_excludes_passwords(): void
    {
        $request = Request::create('/sanitize', 'POST', [
            'name' => "  Nama\r\nBaris\x00  ",
            'password' => "  rahasia\r\n  ",
            'account' => [
                'password_confirmation' => "  konfirmasi\r\n  ",
            ],
        ]);

        (new \App\Http\Middleware\TrimStrings)->handle($request, fn () => response('ok'));

        $this->assertSame("Nama\nBaris", $request->input('name'));
        $this->assertSame("  rahasia\r\n  ", $request->input('password'));
        $this->assertSame(
            "  konfirmasi\r\n  ",
            $request->input('account.password_confirmation')
        );
    }

    public function test_forum_store_persists_sanitized_multiline_text(): void
    {
        $author = $this->createUserWithPermissions(
            ['forum.view', 'forum.create'],
            [],
            'Penulis Sanitasi'
        );

        $this->actingAs($author)
            ->post(route('forum.store'), [
                'title' => "  Judul\r\nAman\x00  ",
                'category' => " Umum\x07 ",
                'description' => "  Baris satu\r\nBaris dua\x0B  ",
            ])
            ->assertRedirect();

        $discussion = Discussion::query()->firstOrFail();

        $this->assertSame("Judul\nAman", $discussion->title);
        $this->assertSame('Umum', $discussion->category);
        $this->assertSame("Baris satu\nBaris dua", $discussion->description);
    }

    public function test_announcement_content_is_escaped_when_rendered(): void
    {
        $manager = $this->createUserWithPermissions(
            ['announcement.view', 'announcement.create'],
            [],
            'Pengelola Pengumuman Aman'
        );

        $announcement = Announcement::factory()->create([
            'user_id' => $manager->id,
            'title' => '<script>alert("judul")</script>',
            'content' => '<img src=x onerror=alert("konten")>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->actingAs($manager)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertDontSee('<script>alert("judul")</script>', false)
            ->assertDontSee('<img src=x onerror=alert("konten")>', false)
            ->assertSee('&lt;script&gt;alert(&quot;judul&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(&quot;konten&quot;)&gt;', false);
    }

    public function test_all_blade_raw_echoes_use_escaped_content(): void
    {
        $rawEchoes = [];

        foreach (File::allFiles(resource_path('views')) as $view) {
            $contents = File::get($view->getPathname());

            if (preg_match_all('/\{!!(.*?)!!\}/s', $contents, $matches) === false) {
                continue;
            }

            foreach ($matches[1] as $expression) {
                $rawEchoes[] = [$view->getRelativePathname(), trim($expression)];
            }
        }

        $this->assertNotEmpty($rawEchoes, 'Tidak ada echo mentah Blade yang ditemukan untuk diaudit.');

        foreach ($rawEchoes as [$path, $expression]) {
            $this->assertMatchesRegularExpression(
                '/^nl2br\(e\(.+\)\)$/s',
                $expression,
                "Echo mentah pada {$path} harus membungkus konten dengan e()."
            );
        }
    }

    public function test_web_write_routes_are_protected_by_csrf_without_exclusions(): void
    {
        $router = $this->app['router'];

        $this->assertContains(VerifyCsrfToken::class, $router->getMiddlewareGroups()['web']);

        foreach ($router->getRoutes() as $route) {
            if (array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) === []) {
                continue;
            }

            // Ignition registers development-only tooling routes outside the web group.
            if (str_starts_with($route->uri(), '_ignition')) {
                continue;
            }

            $middleware = $route->gatherMiddleware();

            $this->assertTrue(
                in_array('web', $middleware, true)
                    || in_array(VerifyCsrfToken::class, $middleware, true),
                "Route {$route->uri()} tidak dilindungi middleware web/CSRF."
            );
        }

        $middleware = $this->app->make(VerifyCsrfToken::class);
        $property = (new ReflectionClass(VerifyCsrfToken::class))->getProperty('except');
        $property->setAccessible(true);

        $this->assertSame([], $property->getValue($middleware));
    }

    public function test_csrf_middleware_rejects_missing_token_and_accepts_a_valid_token(): void
    {
        $middleware = new class($this->app, $this->app->make('encrypter')) extends VerifyCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $session = $this->app['session']->driver();
        $session->start();

        $request = Request::create('/documents', 'POST');
        $request->setLaravelSession($session);

        try {
            $middleware->handle($request, fn () => response('ok'));
            $this->fail('Permintaan tanpa token CSRF seharusnya ditolak.');
        } catch (TokenMismatchException $exception) {
            $this->assertSame('CSRF token mismatch.', $exception->getMessage());
        }

        $validRequest = Request::create('/documents', 'POST', [
            '_token' => $session->token(),
        ]);
        $validRequest->setLaravelSession($session);

        $response = $middleware->handle($validRequest, fn () => response('ok'));

        $this->assertSame('ok', $response->getContent());
    }

    public function test_document_upload_rejects_dangerous_files_and_stores_a_hashed_name(): void
    {
        $manager = $this->createUserWithPermissions(
            ['document.view', 'document.create', 'document.download'],
            [],
            'Pengelola Dokumen Aman'
        );

        $payload = [
            'title' => 'Dokumen Keamanan',
            'type' => 'Umum',
            'description' => 'Dokumen untuk pengujian keamanan unggah.',
        ];

        $dangerousFiles = [
            UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo "x"; ?>')
                ->mimeType('application/x-php'),
            UploadedFile::fake()->create('laporan.pdf.php', 10, 'application/pdf'),
        ];

        foreach ($dangerousFiles as $dangerousFile) {
            $this->actingAs($manager)
                ->post(route('documents.store'), $payload + ['file' => $dangerousFile])
                ->assertSessionHasErrors('file');
        }

        $this->assertDatabaseCount('documents', 0);

        $file = UploadedFile::fake()->create('..\\..\\Laporan Akhir.pdf', 128, 'application/pdf');

        $this->actingAs($manager)
            ->post(route('documents.store'), $payload + ['file' => $file])
            ->assertRedirect();

        $document = Document::query()->firstOrFail();

        $this->assertSame('Laporan Akhir.pdf', $document->file_name);
        $this->assertMatchesRegularExpression(
            '~^documents/[A-Za-z0-9]{40}\.pdf$~',
            $document->file_path
        );
        $this->assertStringNotContainsString('..', $document->file_path);
        Storage::disk('private')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
    }

    public function test_activity_image_upload_rejects_php_extension_and_stores_a_hashed_name(): void
    {
        $manager = $this->createUserWithPermissions(
            ['activity.view', 'activity.create'],
            [],
            'Pengelola Kegiatan Aman'
        );

        $payload = [
            'title' => 'Kegiatan Aman',
            'type' => 'Seminar',
            'description' => 'Kegiatan untuk pengujian keamanan unggah.',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
        ];

        $this->actingAs($manager)
            ->post(route('activities.store'), $payload + [
                'image' => UploadedFile::fake()->create('gambar.php', 10, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('activities', 0);

        $this->actingAs($manager)
            ->post(route('activities.store'), $payload + [
                'image' => UploadedFile::fake()->image('kegiatan.jpg', 800, 600),
            ])
            ->assertRedirect();

        $activity = Activity::query()->firstOrFail();

        $this->assertMatchesRegularExpression(
            '~^activities/[A-Za-z0-9]{40}\.(jpg|jpeg)$~',
            $activity->image
        );
        Storage::disk('public')->assertExists($activity->image);
    }

    public function test_announcement_image_upload_rejects_php_extension_and_stores_a_hashed_name(): void
    {
        $manager = $this->createUserWithPermissions(
            ['announcement.view', 'announcement.create'],
            [],
            'Pengelola Pengumuman Gambar'
        );

        $payload = [
            'title' => 'Pengumuman Aman',
            'content' => 'Isi pengumuman untuk pengujian keamanan unggah.',
            'category' => 'Umum',
        ];

        $this->actingAs($manager)
            ->post(route('announcements.store'), $payload + [
                'image' => UploadedFile::fake()->create('gambar.php', 10, 'image/jpeg'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('announcements', 0);

        $this->actingAs($manager)
            ->post(route('announcements.store'), $payload + [
                'image' => UploadedFile::fake()->image('pengumuman.jpg', 800, 600),
            ])
            ->assertRedirect();

        $announcement = Announcement::query()->firstOrFail();

        $this->assertMatchesRegularExpression(
            '~^announcements/[A-Za-z0-9]{40}\.(jpg|jpeg)$~',
            $announcement->image
        );
        Storage::disk('public')->assertExists($announcement->image);
    }

    public function test_document_download_is_private_and_hardened(): void
    {
        $viewer = $this->createUserWithPermissions(
            ['document.view', 'document.download'],
            [],
            'Pengunduh Dokumen Aman'
        );

        Storage::disk('private')->put('documents/aman.pdf', 'isi dokumen');
        Storage::disk('private')->put('documents/tidak-aman.html', '<script>alert(1)</script>');

        $document = Document::factory()->create([
            'user_id' => $viewer->id,
            'file_path' => 'documents/aman.pdf',
            'file_name' => '../aman.pdf',
            'file_mime' => 'application/pdf',
        ]);

        $unsafeDocument = Document::factory()->create([
            'user_id' => $viewer->id,
            'file_path' => 'documents/tidak-aman.html',
            'file_name' => 'tidak-aman.html',
            'file_mime' => 'text/html',
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('documents.download', $document));

        $response
            ->assertOk()
            ->assertDownload('aman.pdf')
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');

        $cacheControl = (string) $response->headers->get('cache-control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);

        $this->actingAs($viewer)
            ->get(route('documents.download', $unsafeDocument))
            ->assertOk()
            ->assertHeader('content-type', 'application/octet-stream')
            ->assertHeader('x-content-type-options', 'nosniff');
    }
}
