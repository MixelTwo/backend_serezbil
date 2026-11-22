const config = JSON.parse(document.querySelector("#app-config").textContent);
const csrfMeta = document.querySelector(`meta[name="csrf-token"]`);

const curPage = config.page
const curUser = config.user
const curParams = config.params

console.log(curPage, curUser, curParams);

async function api(path, { method = "GET", body } = {})
{
    method = method.toUpperCase();
    const headers = { Accept: "application/json" };
    if (!["GET", "HEAD"].includes(method)) headers["X-CSRF-Token"] = csrfMeta.content;
    if (body !== undefined) headers["Content-Type"] = "application/json";

    const response = await fetch("/api" + path, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const token = response.headers.get("X-CSRF-Token");
    if (token) csrfMeta.content = token;
    if (method === "HEAD" || response.status === 204)
    {
        if (!response.ok) throw new ApiError(`Ошибка HTTP ${response.status}`, response.status);
        return null;
    }
    const result = await response.json();
    if (!response.ok) throw new ApiError(result.msg || `Ошибка HTTP ${response.status}`, response.status, result.code || "network_error");
    return result.data;
}

class ApiError extends Error
{
    constructor(message, status = 0, code = "network_error")
    {
        super(message);
        this.status = status;
        this.code = code;
    }
}