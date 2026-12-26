@extends('layouts.app')
@section('title', 'Audit Log')
@section('content')
<div class="page-heading"><div><h1>Audit Log</h1><p>Aktivitas penting dalam sistem.</p></div></div>
<section class="content-section"><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Alamat IP</th></tr></thead><tbody>
@forelse ($logs as $log)<tr><td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'Sistem' }}</td><td>{{ $log->action }}</td><td>{{ class_basename($log->subject_type ?? '—') }} #{{ $log->subject_id }}</td><td>{{ $log->ip_address ?? '—' }}</td></tr>
@empty <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada aktivitas.</td></tr> @endforelse</tbody></table></div><div class="mt-3">{{ $logs->links() }}</div></section>
@endsection
