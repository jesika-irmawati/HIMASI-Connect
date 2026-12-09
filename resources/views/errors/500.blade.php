@extends('errors.layout')

@section('title', __('Terjadi Kesalahan'))
@section('code', '500')
@section('heading', __('Terjadi kesalahan pada server'))
@section('message', __('Sistem tidak dapat memproses permintaan Anda saat ini. Silakan coba beberapa saat lagi. Jika masalah berlanjut, hubungi administrator.'))
