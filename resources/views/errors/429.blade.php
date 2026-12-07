@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan')
@section('code', '429')
@section('heading', 'Terlalu banyak permintaan')
@section('message', $message ?? 'Anda mengirim terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat lalu coba lagi.')
