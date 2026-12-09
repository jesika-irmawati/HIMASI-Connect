@extends('errors.layout')

@section('title', __('Terlalu Banyak Permintaan'))
@section('code', '429')
@section('heading', __('Terlalu banyak permintaan'))
@section('message', $message ?? __('Anda mengirim terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat lalu coba lagi.'))
