@extends('layouts.admin')

@section('page-title', 'Edit Pengeluaran Modal')

@section('admin-content')
<div class="card">
    <div class="card-header">
        <div>
            <h4 class="mb-1 font-weight-bold">Edit Pengeluaran Modal</h4>
            <small class="text-muted">Perbarui rincian pengeluaran dan alokasinya.</small>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('capital.update', $contribution) }}">
            @csrf
            @method('PUT')
            @include('admin.capital._fields')
            <div class="sis-finance-actions justify-content-end">
                <a href="{{ route('capital.index') }}" class="btn btn-outline-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
