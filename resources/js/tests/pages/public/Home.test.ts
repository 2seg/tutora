import { afterEach, describe, expect, it, vi } from 'vitest';
import { createApp, type App } from 'vue';
import Home from '@/pages/public/Home.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: { render: () => null },
    Link: { render: () => null },
    usePage: () => ({ props: { auth: { user: null } } }),
}));

describe('Home', () => {
    let app: App;

    afterEach(() => app.unmount());

    it('explains the use of Google Calendar on the default tab', () => {
        const container = document.createElement('div');
        app = createApp(Home, { teacherSlug: null });
        app.config.globalProperties.$t = (key: string) => key;

        app.mount(container);

        expect(container.textContent).toContain('home.learn.tagline');
        expect(container.textContent).toContain('home.google_calendar');
    });
});
