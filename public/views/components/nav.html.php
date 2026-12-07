<?php $currentNav = (string) ($activeNav ?? 'home'); ?>
<nav class="mobile-nav" aria-label="Główna nawigacja">
    <h2 class="visually-hidden">Nawigacja główna</h2>
    <ul class="mobile-nav-list">
        <li class="mobile-nav-item">
            <a href="/home" class="mobile-nav-link<?= $currentNav === 'home' ? ' active' : '' ?>"<?= $currentNav === 'home' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon">🏠</span>
                <span>Baza</span>
            </a>
        </li>
        <li class="mobile-nav-item">
            <a href="/region" class="mobile-nav-link<?= $currentNav === 'region' ? ' active' : '' ?>"<?= $currentNav === 'region' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon">🎯</span>
                <span>Rejon</span>
            </a>
        </li>
        <li class="mobile-nav-item nav-item-action">
            <a href="/game-create" class="mobile-nav-link mobile-nav-link-add<?= $currentNav === 'game-create' ? ' active' : '' ?>" aria-label="Dodaj ustawkę"<?= $currentNav === 'game-create' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon-add">+</span>
                <span class="nav-label-add">Dodaj ustawkę</span>
            </a>
        </li>
        <li class="mobile-nav-item">
            <a href="/locker-room" class="mobile-nav-link<?= $currentNav === 'locker-room' ? ' active' : '' ?>"<?= $currentNav === 'locker-room' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon">👕</span>
                <span>Szatnia</span>
            </a>
        </li>
        <li class="mobile-nav-item">
            <a href="/profile" class="mobile-nav-link<?= $currentNav === 'profile' ? ' active' : '' ?>"<?= $currentNav === 'profile' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon">👤</span>
                <span>Profil</span>
            </a>
        </li>
        <li class="mobile-nav-item nav-item-settings">
            <a href="/settings" class="mobile-nav-link<?= $currentNav === 'settings' ? ' active' : '' ?>"<?= $currentNav === 'settings' ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon">⚙️</span>
                <span>Ustawienia</span>
            </a>
        </li>
        <li class="mobile-nav-item nav-item-theme">
            <button type="button" class="theme-toggle" aria-label="Przełącz motyw" title="Przełącz motyw">
                <span class="theme-toggle-icon" aria-hidden="true">🌙</span>
                <span class="theme-toggle-label">Motyw</span>
            </button>
        </li>
    </ul>
</nav>
