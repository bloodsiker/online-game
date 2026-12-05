<div class="admin-impersonation-banner" role="status">
    <span>Вы вошли как <strong>{{ auth()->user()?->name }}</strong></span>
    <form action="{{ route('admin.impersonation.return') }}" method="post">
        @csrf
        <button type="submit">Вернуться в админку</button>
    </form>
</div>
<style>
    .admin-impersonation-banner {
        position: fixed;
        z-index: 2147483000;
        top: 8px;
        left: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        max-width: calc(100vw - 24px);
        padding: 8px 12px;
        transform: translateX(-50%);
        border: 1px solid #8c5b1b;
        border-radius: 5px;
        background: #fff1c9;
        box-shadow: 0 2px 10px rgb(0 0 0 / 35%);
        color: #3d2814;
        font: 13px/1.3 Arial, sans-serif;
    }
    .admin-impersonation-banner form { margin: 0; }
    .admin-impersonation-banner button {
        padding: 5px 9px;
        border: 1px solid #76501c;
        border-radius: 3px;
        background: #7b351a;
        color: #fff;
        cursor: pointer;
        font: inherit;
        font-weight: 700;
        white-space: nowrap;
    }
    @media (max-width: 480px) {
        .admin-impersonation-banner { gap: 7px; padding: 6px 8px; font-size: 11px; }
    }
</style>
