const form = document.getElementById("signup-form");
const errorArea = document.getElementById("signup-error");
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
        const result = await response.json();

        if (!response.ok) {
            errorArea.textContent = result.errors?.join(" ") || "Signup failed.";
            return;
        }

        window.location.assign(result.redirect);
    } catch {
        errorArea.textContent = "Could not complete signup. Please try again.";
    } finally {
        submitButton.disabled = false;
    }
});
