<script setup>
import { nextTick, ref } from 'vue';

// Light/dark theme. The initial class is set by app.blade.php before paint; this keeps it in sync.
// Read straight away rather than on mount, so the icon doesn't play its swap animation on page load.
const isDark = ref(document.documentElement.classList.contains('dark'));

const applyTheme = (dark) => {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    try {
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    } catch {
        // Storage unavailable (e.g. private mode): the choice lasts for this page only.
    }
};

// How long the new theme takes to spread across the page.
const THEME_REVEAL_MS = 500;

/**
 * Switch theme, with the new colours spreading out in a circle from the toggle.
 *
 * Uses the View Transitions API: the browser snapshots the old page, we switch theme, and the
 * new page is revealed through a growing circle. Browsers without it, and visitors who ask
 * for reduced motion, get an instant switch.
 */
const toggleTheme = async (event) => {
    const dark = !isDark.value;
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    if (!document.startViewTransition || reduceMotion) {
        applyTheme(dark);
        return;
    }

    // The circle starts at the centre of the toggle and grows to reach the farthest corner.
    const button = event.currentTarget.getBoundingClientRect();
    const x = button.left + button.width / 2;
    const y = button.top + button.height / 2;
    const radius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    // Marks this transition as the theme switch, so app.css only replaces the default
    // cross-fade here and not on any other view transition.
    const root = document.documentElement;
    root.dataset.themeTransition = '';

    const transition = document.startViewTransition(async () => {
        applyTheme(dark);
        await nextTick();
    });

    transition.finished.finally(() => delete root.dataset.themeTransition);

    try {
        await transition.ready;
    } catch {
        return; // Skipped by the browser: the theme has still changed, just without the animation.
    }

    root.animate(
        {
            clipPath: [
                `circle(0px at ${x}px ${y}px)`,
                `circle(${radius}px at ${x}px ${y}px)`,
            ],
        },
        {
            duration: THEME_REVEAL_MS,
            easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
            pseudoElement: '::view-transition-new(root)',
        },
    );
};
</script>

<template>
    <button
        type="button"
        class="theme-item"
        :aria-pressed="isDark"
        @click="toggleTheme"
    >
        <!-- The icons swap with a spin; both sit in the same grid cell while they overlap. -->
        <span class="theme-swap">
            <Transition name="theme-icon">
                <!-- Sun, shown in dark mode -->
                <svg
                    v-if="isDark"
                    class="theme-icon"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    aria-hidden="true"
                >
                    <circle class="sun-core" cx="12" cy="12" r="4" />
                    <path
                        class="sun-rays"
                        d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"
                    />
                </svg>
                <!-- Moon, shown in light mode -->
                <svg
                    v-else
                    class="theme-icon"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        class="moon"
                        d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"
                    />
                </svg>
            </Transition>
        </span>
        {{ isDark ? 'Light mode' : 'Dark mode' }}
    </button>
</template>

<style scoped>
/* A one-cell grid, so the outgoing and incoming icons overlap while they swap. */
.theme-swap {
    display: inline-grid;
}
.theme-icon {
    grid-area: 1 / 1;
    width: 20px;
    height: 20px;
    /* The shapes grow on hover; don't clip the sun's rays at the icon's edges. */
    overflow: visible;
}
/* Icon swap: the old icon spins out one way while the new one spins in, growing from half size. */
.theme-icon-enter-active,
.theme-icon-leave-active {
    transition:
        transform 0.4s cubic-bezier(0.4, 0, 0.2, 1),
        opacity 0.3s ease;
}
.theme-icon-enter-from {
    opacity: 0;
    transform: rotate(-90deg) scale(0.5);
}
.theme-icon-leave-to {
    opacity: 0;
    transform: rotate(90deg) scale(0.5);
}
/*
 * Hover (and keyboard focus): the icon grows; the sun's rays turn and its centre swells a little more;
 * the moon rocks back.
 * These move the shapes inside the icon, not the icon itself, whose transform the swap above uses:
 * the pointer is still over the button just after a click, and a hover transform on the icon would
 * cancel the swap.
 */
.sun-rays,
.sun-core,
.moon {
    transform-box: view-box;
    transform-origin: center;
    transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); /* slight overshoot */
}
.theme-item:hover .sun-rays,
.theme-item:focus-visible .sun-rays {
    transform: rotate(45deg) scale(1.2);
}
.theme-item:hover .sun-core,
.theme-item:focus-visible .sun-core {
    transform: scale(1.35);
}
.theme-item:hover .moon,
.theme-item:focus-visible .moon {
    transform: rotate(-20deg) scale(1.2);
}
@media (prefers-reduced-motion: reduce) {
    .theme-icon-enter-active,
    .theme-icon-leave-active,
    .sun-rays,
    .sun-core,
    .moon {
        transition: none;
    }
    .theme-item:hover .sun-rays,
    .theme-item:focus-visible .sun-rays,
    .theme-item:hover .sun-core,
    .theme-item:focus-visible .sun-core,
    .theme-item:hover .moon,
    .theme-item:focus-visible .moon {
        transform: none;
    }
}
</style>
