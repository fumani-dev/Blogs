import tailwindcss from "@tailwindcss/vite";
import { defineConfig } from "vite";

const phpBackend = process.env.PHP_BACKEND_URL || "http://127.0.0.1:8080";

export default defineConfig({
    plugins: [tailwindcss()],
    server: {
        proxy: {
            "/server/login.php": phpBackend,
            "/server/signup.php": phpBackend,
            "/server/session.php": phpBackend,
            "/server/signout.php": phpBackend,
            "/server/public/api/blogs.php": phpBackend,
        },
    },
    build: {
        rollupOptions: {
            input: [
                "index.html",
                "login.html",
                "signup.html",
                "err/code_403.html",
                "err/code_404.html",
                "err/code_405.html",
                "err/code_500.html",
                "err/code_503.html",
            ],
        },
    },
});
