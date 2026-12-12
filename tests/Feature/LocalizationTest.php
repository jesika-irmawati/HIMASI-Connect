<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_application_uses_indonesian_locale(): void
    {
        $this->assertSame('id', app()->getLocale());
    }

    public function test_auth_and_password_messages_are_translated_to_indonesian(): void
    {
        $this->assertSame(
            'Email/NIM atau kata sandi yang dimasukkan tidak sesuai.',
            __('auth.failed')
        );
        $this->assertSame(
            'Akun Anda telah dinonaktifkan. Silakan hubungi Super User.',
            __('auth.inactive')
        );
        $this->assertSame(
            'Anda tidak memiliki hak akses untuk mengakses halaman ini.',
            __('auth.forbidden')
        );
        $this->assertSame(
            'Sistem harus memiliki minimal satu Super User aktif.',
            __('auth.last_super_user')
        );
        $this->assertSame(
            'Tautan pengaturan ulang kata sandi telah dikirim ke email Anda.',
            __('passwords.sent')
        );
    }

    public function test_validation_and_pagination_messages_are_translated_to_indonesian(): void
    {
        $required = __('validation.required', [
            'attribute' => __('validation.attributes.email'),
        ]);

        $this->assertSame('Kolom Alamat email wajib diisi.', $required);
        $this->assertStringContainsString('Berikutnya', __('pagination.next'));
    }

    public function test_english_translations_are_available_for_auth_validation_and_pagination(): void
    {
        $this->assertSame(
            'The email/NIM or password is incorrect.',
            __('auth.failed', [], 'en')
        );

        $required = __('validation.required', [
            'attribute' => __('validation.attributes.email', [], 'en'),
        ], 'en');

        $this->assertSame('The Email address field is required.', $required);
        $this->assertStringContainsString('Next', __('pagination.next', [], 'en'));
    }

    public function test_every_translation_key_has_an_english_translation(): void
    {
        $translations = json_decode((string) file_get_contents(lang_path('en.json')), true);

        $this->assertIsArray($translations, 'lang/en.json must contain a valid JSON object.');

        $phpTranslations = [];
        foreach (glob(lang_path('en/*.php')) as $file) {
            $prefix = basename($file, '.php');
            foreach (array_keys(require $file) as $key) {
                $phpTranslations[] = $prefix.'.'.$key;
            }
        }

        $missing = [];

        foreach ([resource_path('views'), app_path()] as $path) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));

            foreach ($files as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = (string) file_get_contents($file->getPathname());
                preg_match_all("/__\(\s*'((?:[^'\\\\]|\\\\.)*)'/", $content, $matches);

                foreach ($matches[1] as $key) {
                    $key = str_replace(["\\'", '\\\\'], ["'", '\\'], $key);

                    if ($key === '.') {
                        continue;
                    }

                    if (! array_key_exists($key, $translations) && ! in_array($key, $phpTranslations, true)) {
                        $missing[] = $key.' ('.$file->getFilename().')';
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing English translations.');
    }
}
