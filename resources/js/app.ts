import { createInertiaApp } from '@inertiajs/vue3';

const appName = import.meta.env.VITE_APP_NAME || 'Clothes Store';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        // v-focus: focus the element when it appears (v-focus="false" skips it).
        // v-focus.keep-scroll: focus it without scrolling the page to it, e.g. a scan box that
        // takes focus again after each scan while the person is further down the page.
        app.directive('focus', {
            mounted: (el: HTMLElement, binding) => {
                if (binding.value !== false) {
                    el.focus({
                        preventScroll: Boolean(
                            binding.modifiers['keep-scroll'],
                        ),
                    });
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});
