<x-layouts.admin title="Audit log">
    <h1 class="text-2xl font-semibold">Audit log</h1>
    <form method="GET" class="mt-4"><label class="text-sm">Aksi <select name="action" class="rounded border px-2 py-1"><option value="">Semua</option>@foreach ($actions as $availableAction)<option value="{{ $availableAction }}" @selected($action === $availableAction)>{{ $availableAction }}</option>@endforeach</select></label></form>
    <table class="mt-6 w-full text-left text-sm"><thead><tr><th>Waktu</th><th>Aksi</th><th>Admin</th></tr></thead><tbody>@forelse ($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->action }}</td><td>{{ $log->user?->email }}</td></tr>@empty<tr><td colspan="3">Belum ada audit log.</td></tr>@endforelse</tbody></table>
    {{ $logs->links() }}
</x-layouts.admin>
