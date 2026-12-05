import { showErrorPage } from "./error-pages.js";

const form = document.getElementById("login-form");
const errorArea = document.getElementById("login-error");
const submitButton = form.querySelector('button[type="submit"]');

form.addEventListener("submit", async event => {
    event.preventDefault();
    errorArea.textContent = "";
    submitButton.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: form.method,
            body: new FormData(form),
        });
        if (showErrorPage(response.status)) return;
        const result = await response.json();

        if (!response.ok) {
            errorArea.textContent = result.errors?.join(" ") || "Login failed.";
            return;
        }

        window.location.assign(result.redirect);
    } catch {
        errorArea.textContent = "Could not complete login. Please try again.";
    } finally {
        submitButton.disabled = false;
    }
});

