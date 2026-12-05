import { showErrorPage } from "./error-pages.js";

export async function signOut(event) {
    const logoutBtn = event.currentTarget;
    logoutBtn.disabled = true;

    try {
        const response = await fetch("/server/signout.php", {
            method: "POST",
            headers: { Accept: "application/json" },
        });

        if (showErrorPage(response.status)) return;
        const data = await response.json();
        if (!response.ok || !data.redirect) {
            throw new Error(data.errors?.join(" ") || "Logout failed.");
        }

        window.location.replace(data.redirect);
    } catch (error) {
        console.error(error);
        logoutBtn.disabled = false;
    }
}

