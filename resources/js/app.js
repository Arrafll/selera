import './bootstrap';
import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { ZiggyVue } from 'ziggy-js'
import '../css/app.css'

// The server prints the colours on a full load; this keeps them right when
// Inertia moves between pages without one (e.g. login → owner panel).
function applyBranding(page) {
    const branding = page?.props?.restaurant?.branding
    if (!branding) return

    for (const [shade, color] of Object.entries(branding.colors)) {
        document.documentElement.style.setProperty(`--brand-${shade}`, color)
    }
    document.querySelector('link[rel="icon"]')?.setAttribute('href', branding.favicon_url)
}

router.on('navigate', (event) => applyBranding(event.detail.page))
router.on('success', (event) => applyBranding(event.detail.page))

createInertiaApp({
    title: (title, page) => {
        const siteName = page?.props?.siteName ?? 'Selera'

        return title ? `${title} - ${siteName}` : siteName
    },

    resolve: name =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ),

    setup({ el, App, props, plugin }) {
        window.Ziggy = props.initialPage.props.ziggy
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue, props.initialPage.props.ziggy)
            .mount(el)
    },
})
