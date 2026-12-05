import { getBlogs } from "./blogs.js";
import { showErrorPage } from "./error-pages.js";
import { signOut } from "./signout.js";

let blogs;
// Show five posts on the first render and five more per click.
const pageSize = 6;

const nav = document.getElementById("nav");
const blogsArea = document.getElementById("blogsArea");
const loadMoreBtnContainer = document.getElementById("loadMoreBtnContainer");
const template = document.getElementById("template");

const navLinks = ["subscribe", "Get in touch", "Login"];

navLinks.forEach((link, index) => {
    const a = document.createElement("a");
    a.className = "py-2 px-3 tracking-wider underline underline" + "underline-offset-11 font-semibold";

    a.textContent = link;
    a.href = "/src/" + link + ".php";

    if (index === 1) {
        a.href = "contact.php";
    } else if (a.textContent === "Login") {
        a.id = "login-link";
        a.className = "bg-white color-black px-5 rounded-2xl py-2 tracking-wider underline-offset-11 font-semibold";
        a.href = `${import.meta.env.BASE_URL}login.html`;
    }

    nav.appendChild(a);
});

async function updateSessionNav() {
    try {
        const response = await fetch("/server/session.php");
        if (!response.ok) throw new Error(`Session check failed (${response.status})`);
        const { loggedIn, username } = await response.json();
        if (loggedIn === true) {
            const loginLink = document.getElementById("login-link");
            const userBtnContainer = document.createElement("div");
            userBtnContainer.className = "relative self-start";

            const userBtn = document.createElement("button");
            userBtn.type = "button";
            userBtn.className =
                "flex items-center gap-3 rounded-full bg-white px-5 py-2 font-semibold text-black shadow-sm hover:bg-amber-50 focus-visible:outline-2 focus-visible:outline-offset-2";
            userBtn.setAttribute("aria-controls", "account-dropdown");
            userBtn.setAttribute("aria-expanded", "false");
            userBtn.textContent = username
                ? `Hi, ${username.charAt(0).toUpperCase() + String(username).slice(1)}`
                : "Your account";

            const chevron = document.createElement("span");
            chevron.className = "size-2 -translate-y-0.5 rotate-45 border-r-2 border-b-2 transition-transform";
            chevron.setAttribute("aria-hidden", "true");
            userBtn.appendChild(chevron);

            const dropdown = document.createElement("div");
            dropdown.id = "account-dropdown";
            dropdown.hidden = true;
            dropdown.className =
                "absolute right-0 top-full z-20 mt-2 min-w-40 rounded-xl border border-amber-200 bg-white p-1.5 shadow-lg";

            const logoutBtn = document.createElement("button");
            logoutBtn.className =
                "w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-2 disabled:opacity-50";
            logoutBtn.id = "logoutBtn";
            logoutBtn.type = "button";
            logoutBtn.textContent = "Logout";
            logoutBtn.addEventListener("click", signOut);
            dropdown.appendChild(logoutBtn);
            userBtnContainer.append(userBtn, dropdown);

            loginLink.replaceWith(userBtnContainer);

            function setDropdownOpen(open) {
                dropdown.hidden = !open;
                userBtn.setAttribute("aria-expanded", String(open));
                chevron.classList.toggle("-rotate-135", open);
            }

            userBtn.addEventListener("click", () => setDropdownOpen(dropdown.hidden));
            document.addEventListener("click", event => {
                if (!dropdown.hidden && !userBtnContainer.contains(event.target)) {
                    setDropdownOpen(false);
                }
            });
            document.addEventListener("keydown", event => {
                if (event.key === "Escape" && !dropdown.hidden) {
                    setDropdownOpen(false);
                    userBtn.focus();
                }
            });
        }
    } catch (error) {
        console.warn(error);
    }
}

updateSessionNav();

document.getElementById("form").addEventListener("submit", e => {
    e.preventDefault();

    if (!blogs) return;

    const searchFor = document.getElementById("searchFor").value;

    const filteredBlogs = blogs.filter(blog => {
        return blog.title.toLowerCase().includes(searchFor.toLowerCase());
    });

    // A new search starts the filtered list at its first batch.
    displayBlogs(filteredBlogs);
});

function displayBlogs(posts) {
    // Reset the grid and its separate controls when a new search starts.
    blogsArea.replaceChildren();
    loadMoreBtnContainer.replaceChildren();

    // There is nothing to paginate when the search has no matches.
    if (posts.length === 0) {
        blogsArea.textContent = "No blogs found.";
        return;
    }

    // Each set of results gets its own button and pagination count.
    const loadMoreBtn = document.createElement("button");
    loadMoreBtn.type = "button";
    loadMoreBtn.className = "py-2 px-6 border bg-black text-white mt-5";
    loadMoreBtn.textContent = "+ Load more +";
    let visibleCount = 0;

    function appendNextPage() {
        // Start the next batch after the posts already on screen.
        const nextPage = posts.slice(visibleCount, visibleCount + pageSize);
        nextPage.forEach(blog => {
            // Only post cards go into the grid.
            blogsArea.appendChild(renderBlog(blog));
        });
        // The last batch may contain fewer than five posts.
        visibleCount += nextPage.length;
        loadMoreBtn.hidden = visibleCount >= posts.length;
    }

    loadMoreBtnContainer.appendChild(loadMoreBtn);
    loadMoreBtn.addEventListener("click", appendNextPage);
    appendNextPage();
}

function renderBlog(blog) {
    // Clone the template so each post gets its own card.
    const article = template.content.cloneNode(true);
    if (blog.cover_image) {
        const cover = article.querySelector("img");
        cover.src = `${import.meta.env.BASE_URL}${blog.cover_image}`;
        cover.hidden = false;
    }

    article.querySelector("#title").textContent = blog.title;
    article.querySelector("#timestamp").textContent = blog.date;
    article.querySelector("#content").textContent = blog.content;
    //article.querySelector("#manageBtn").textContent = "edit";

    // Add the tags to this card while the clone is still off-screen.
    const tagsArea = article.querySelector("#tags");
    blog.tags.forEach(tag => {
        const div = document.createElement("div");
        div.className = "text-sm rounded-full bg-slate-200 py-1 px-2";

        div.textContent = tag;
        tagsArea.appendChild(div);
    });
    return article;
}

try {
    blogs = await getBlogs();
    displayBlogs(blogs);
} catch (error) {
    console.error(error);
    if (!showErrorPage(error.status)) {
        blogsArea.textContent = "Could not load blogs. Please refresh to try again.";
    }
}
