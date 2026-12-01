@extends('layouts.staff')

@section('title', 'Tra cứu & Soát vé')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1 text-light fw-bold">Tra cứu &amp; Soát vé</h3>
        <p class="text-muted mb-0">Nhập mã vé, mã đơn đặt hoặc thông tin khách hàng để kiểm tra và soát vé vào rạp.</p>
    </div>
</div>

<div class="card p-4 mb-4 border-secondary">
    <form method="GET" action="{{ route('staff.tickets') }}">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label text-light small mb-1">Từ khóa</label>
                <input type="text" name="q" class="form-control" placeholder="Mã vé, mã đơn, tên hoặc SĐT..." value="{{ $query }}">
            </div>
            <div class="col-md-3">
                <label class="form-label text-light small mb-1">Phim</label>
                <select name="movie_id" id="filterMovie" class="form-select">
                    <option value="">-- Tất cả phim --</option>
                    @foreach($movies as $movie)
                        <option value="{{ $movie->id }}" {{ (string) $movieIdFilter === (string) $movie->id ? 'selected' : '' }}>
                            {{ $movie->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-light small mb-1">Suất chiếu</label>
                <select name="showtime_id" id="filterShowtime" class="form-select" {{ $movieIdFilter === '' ? 'disabled' : '' }}>
                    @if($movieIdFilter === '')
                        <option value="">-- Chọn phim trước --</option>
                    @else
                        <option value="">-- Tất cả suất --</option>
                        @foreach($showtimes as $st)
                            <option value="{{ $st->id }}" {{ (string) $showtimeIdFilter === (string) $st->id ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::parse($st->start_time)->format('H:i d/m/Y') }} - {{ $st->room?->name ?? 'N/A' }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-light small mb-1">Trạng thái</label>
                <select name="status" class="form-select">
                    <option value="">-- Tất cả --</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" {{ $statusFilter === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-light small mb-1">Ngày chiếu</label>
                <input type="date" name="show_date" id="filterShowDate" class="form-control" value="{{ $showDateFilter }}">
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-info px-4" type="submit">Tìm kiếm / Lọc</button>
            @if($hasActiveFilters)
                <a href="{{ route('staff.tickets', ['reset' => 1]) }}" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            @endif
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const movieSelect = document.getElementById('filterMovie');
    const showtimeSelect = document.getElementById('filterShowtime');
    const showDateInput = document.getElementById('filterShowDate');
    const showtimesUrl = "{{ route('staff.showtimes') }}";

    async function loadShowtimes() {
        const movieId = movieSelect.value;
        const showDate = showDateInput.value;

        if (!movieId) {
            showtimeSelect.innerHTML = '<option value="">-- Chọn phim trước --</option>';
            showtimeSelect.disabled = true;
            return;
        }

        showtimeSelect.disabled = true;
        showtimeSelect.innerHTML = '<option value="">Đang tải...</option>';

        try {
            const params = new URLSearchParams({ movie_id: movieId });
            if (showDate) {
                params.append('show_date', showDate);
            }
            const res = await fetch(`${showtimesUrl}?${params.toString()}`);
            const items = await res.json();

            let options = '<option value="">-- Tất cả suất --</option>';
            items.forEach(item => {
                options += `<option value="${item.id}">${item.label}</option>`;
            });
            showtimeSelect.innerHTML = options;
            showtimeSelect.disabled = false;
        } catch (e) {
            showtimeSelect.innerHTML = '<option value="">-- Lỗi tải suất chiếu --</option>';
        }
    }

    movieSelect.addEventListener('change', loadShowtimes);
    showDateInput.addEventListener('change', function () {
        if (movieSelect.value) {
            loadShowtimes();
        }
    });
});
</script>

@if($isCodeSearch)
    <h4 class="text-light mb-3">Kết quả tra cứu mã "{{ $query }}" ({{ $matchedTickets->count() }} vé)</h4>
    @forelse($matchedTickets as $matchedTicket)
        <div class="card p-4 border-info mb-3">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="text-warning mb-2">{{ $matchedTicket->showtime?->movie?->title ?? 'N/A' }}</h4>
                    <p class="mb-1 text-light"><strong>Mã vé:</strong> #{{ $matchedTicket->id }} | <strong>Mã đơn:</strong> #{{ $matchedTicket->booking_id }}</p>
                    <p class="mb-1 text-light"><strong>Khách hàng:</strong> {{ $matchedTicket->booking?->user->full_name ?: $matchedTicket->booking?->user->username ?: 'Khách hàng' }} (SĐT: {{ $matchedTicket->booking?->user->phone ?? 'Chưa cập nhật' }})</p>
                    <p class="mb-1 text-light"><strong>Phòng:</strong> {{ $matchedTicket->showtime?->room?->name ?? 'N/A' }} | <strong>Ghế:</strong> {{ $matchedTicket->seat?->label }} ({{ $matchedTicket->seat?->type }})</p>
                    <p class="mb-1 text-light"><strong>Suất chiếu:</strong> {{ $matchedTicket->showtime ? \Carbon\Carbon::parse($matchedTicket->showtime->start_time)->format('H:i d/m/Y') : 'N/A' }}</p>
                    <p class="mb-0 text-light"><strong>Trạng thái:</strong> <span class="badge bg-warning text-dark">{{ $statuses[$matchedTicket->status] ?? $matchedTicket->status }}</span></p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="{{ route('staff.tickets.show', $matchedTicket) }}" class="btn btn-primary btn-lg">
                        Xử lý / Soát vé
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-warning mb-4">Không tìm thấy vé nào khớp với mã "{{ $query }}".</div>
    @endforelse
@endif

<h5 class="text-light mb-3">
    @if($query !== '' && !$isCodeSearch)
        Kết quả tìm kiếm cho "{{ $query }}" ({{ $tickets->count() }} vé)
    @else
        Danh sách vé ({{ $tickets->count() }} vé)
    @endif
</h5>
<div class="table-responsive rounded-4 shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Mã vé</th>
                <th>Khách hàng</th>
                <th>Phim</th>
                <th>Phòng</th>
                <th>Ghế</th>
                <th>Thời gian chiếu</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tickets as $t)
                <tr>
                    <td><strong>#{{ $t->id }}</strong></td>
                    <td>{{ $t->booking?->user->full_name ?: $t->booking?->user->username ?: 'N/A' }}</td>
                    <td>{{ $t->showtime?->movie?->title ?? 'N/A' }}</td>
                    <td>{{ $t->showtime?->room?->name ?? 'N/A' }}</td>
                    <td>{{ $t->seat?->label }}</td>
                    <td>{{ $t->showtime ? \Carbon\Carbon::parse($t->showtime->start_time)->format('H:i - d/m/Y') : 'N/A' }}</td>
                    <td>
                        <span class="badge bg-secondary">{{ $statuses[$t->status] ?? $t->status }}</span>
                    </td>
                    <td>
                        <a href="{{ route('staff.tickets.show', $t) }}" class="btn btn-sm btn-outline-info">Chi tiết</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-3 text-muted">Không có vé nào phù hợp.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
