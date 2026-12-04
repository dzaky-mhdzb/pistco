@extends('errors.layout')
@section('code', '419')
@section('emoji', '⌛')
@section('title', 'Sesi kedaluwarsa')
@section('message', 'Halaman terlalu lama dibiarkan terbuka. Muat ulang halaman lalu coba lagi.')
@section('actions')<a href="javascript:history.back()" class="btn-secondary btn-lg">Kembali &amp; coba lagi</a>@endsection
