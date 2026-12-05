export async function getBlogs() {
    const response = await fetch('/server/public/api/blogs.php');

    if (!response.ok) {
        throw Object.assign(new Error(`Could not load blogs (${response.status})`), {
            status: response.status,
        });
    }

    return response.json();
}
