<style>
    .gsk-alert {
        position: fixed;
        top: 1rem;
        right: 1rem;
        z-index: 9999;
        min-width: 320px;
        max-width: 420px;
        padding: 0.85rem 1rem;
        border-radius: 0.5rem;
        font-size: 0.85rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.65rem;
        box-shadow: 0 12px 35px rgba(0,0,0,0.12), 0 4px 8px rgba(0,0,0,0.06);
        animation: gsk-alert-in 0.35s ease;
        backdrop-filter: blur(8px);
    }
    .gsk-alert i { font-size: 1.1rem; flex-shrink: 0; }
    .gsk-alert span { flex: 1; }
    .gsk-alert-success {
        background: linear-gradient(135deg, #ecfdf5, #d1fae5);
        color: #065f46;
        border-left: 4px solid #10b981;
    }
    .gsk-alert-success i { color: #059669; }
    .gsk-alert-error {
        background: linear-gradient(135deg, #fef2f2, #fee2e2);
        color: #991b1b;
        border-left: 4px solid #ef4444;
    }
    .gsk-alert-error i { color: #dc2626; }
    .gsk-alert-warning {
        background: linear-gradient(135deg, #fffbeb, #fef3c7);
        color: #92400e;
        border-left: 4px solid #f59e0b;
    }
    .gsk-alert-warning i { color: #d97706; }
    .gsk-alert-hide {
        animation: gsk-alert-out 0.3s ease forwards;
    }
    @keyframes gsk-alert-in {
        from { opacity: 0; transform: translateX(100%) scale(0.95); }
        to { opacity: 1; transform: translateX(0) scale(1); }
    }
    @keyframes gsk-alert-out {
        from { opacity: 1; transform: translateX(0) scale(1); }
        to { opacity: 0; transform: translateX(100%) scale(0.95); }
    }
</style>

@php
    $alerts = [];
    if (Session::has('success')) $alerts[] = ['type' => 'success', 'msg' => Session::get('success')];
    if (Session::has('warning')) $alerts[] = ['type' => 'warning', 'msg' => Session::get('warning')];
    if (Session::has('error')) $alerts[] = ['type' => 'error', 'msg' => Session::get('error')];
@endphp

@foreach ($alerts as $alert)
    <div class="gsk-alert gsk-alert-{{ $alert['type'] }}" data-gsk-alert>
        <i class="bi {{ $alert['type'] === 'success' ? 'bi-check-circle-fill' : ($alert['type'] === 'error' ? 'bi-x-circle-fill' : 'bi-exclamation-triangle-fill') }}"></i>
        <span>{{ $alert['msg'] }}</span>
    </div>
@endforeach

@if (count($alerts) > 0)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-gsk-alert]').forEach(function (el) {
            setTimeout(function () {
                el.classList.add('gsk-alert-hide');
                setTimeout(function () { el.remove(); }, 300);
            }, 3500);
        });
    });
</script>
@endif