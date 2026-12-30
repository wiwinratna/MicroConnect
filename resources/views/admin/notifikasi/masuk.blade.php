@extends('layouts.admin')
@section('title', 'Notifikasi')

@section('content')
<div class="container-fluid p-0">
  @include('admin.notifikasi._tab', ['aktif' => 'masuk'])
  @include('partials.daftar-notifikasi')
</div>
@endsection
