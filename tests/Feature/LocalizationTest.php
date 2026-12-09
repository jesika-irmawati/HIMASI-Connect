<?php

namespace Tests\Feature;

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
}
