@extends('layouts.admin')

@section('title', 'Chi tiết phim: ' . $movie->title)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1 text-light fw-bold">Chi tiết phim: {{ $movie->title }}</h3>
        <p class="text-muted mb-0">Thông tin chi tiết và danh sách suất chiếu của phim.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.movies.edit', $movie) }}" class="btn btn-primary">Sửa phim</a>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-light">&lt; Quay lại Dashboard</a>
    </div>
</div>

@include('admin.movies._detail', ['movie' => $movie])
@endsection
