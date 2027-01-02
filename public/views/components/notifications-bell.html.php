<div class="notifications-widget" data-notifications-widget>
    <button
        type="button"
        class="header-btn notifications-bell-btn"
        data-notifications-toggle
        aria-label="Powiadomienia"
        aria-haspopup="true"
        aria-expanded="false"
        aria-controls="notifications-dropdown"
        title="Powiadomienia"
    >
        <span aria-hidden="true">🔔</span>
        <span class="notifications-count-badge" data-notifications-badge hidden>0</span>
    </button>

    <section
        id="notifications-dropdown"
        class="notifications-dropdown"
        data-notifications-dropdown
        aria-label="Lista powiadomień"
        hidden
    >
        <header class="notifications-dropdown-header">
            <h2 class="notifications-dropdown-title">Powiadomienia</h2>
            <span class="notifications-new-pill" data-notifications-new-pill hidden>0 nowych</span>
        </header>

        <div class="notifications-list-wrap" data-notifications-list role="region" aria-live="polite">
            <p class="notifications-empty">Ładowanie powiadomień...</p>
        </div>

        <footer class="notifications-dropdown-footer">
            <button type="button" class="notifications-mark-all-btn" data-notifications-mark-all disabled>
                <span aria-hidden="true">✓✓</span>
                <span>Oznacz wszystkie</span>
            </button>
            <a href="/locker-room" class="notifications-footer-link">Szatnia →</a>
        </footer>
    </section>
</div>
