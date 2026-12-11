import { usePage } from '@inertiajs/vue3';

export function usePermission() {
    const page = usePage();

    function can(permission) {
        return page.props.auth?.permissions?.includes(permission) ?? false;
    }

    function hasRole(role) {
        return page.props.auth?.roles?.includes(role) ?? false;
    }

    return { can, hasRole };
}
