import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

/** The active restaurant's branding (platform defaults when there is none). */
export function useBranding() {
    const page = usePage()

    return computed(() => page.props.restaurant?.branding ?? {})
}
