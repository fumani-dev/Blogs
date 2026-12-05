const pageStatuses = new Set([403, 404, 405, 500, 503]);

export function showErrorPage(status) {
    if (!pageStatuses.has(status)) return false;

    window.location.assign(`${import.meta.env.BASE_URL}err/code_${status}.html`);
    return true;
}
