import { csrf } from "./config.js";

type QueryValue = string | number | boolean;

export type Query = Record<string, QueryValue | QueryValue[] | null | undefined>;

interface ApiOptions
{
    method?: string;
    body?: unknown;
    query?: Query;
}

export function fileBody(files: Record<string, File | undefined>): FormData
{
    const body = new FormData();
    for (const [name, file] of Object.entries(files))
        if (file) body.set(name, file);
    return body;
}

export class ApiError extends Error
{
    constructor(message: string, public readonly status = 0, public readonly code = "network_error")
    {
        super(message);
        this.name = "ApiError";
    }
}

export async function api<T = unknown>(path: string, options: ApiOptions = {}): Promise<T>
{
    const { body, query } = options;
    const method = (options.method ?? "GET").toUpperCase();
    const url = new URL("/api" + path, location.origin);

    for (const [key, value] of Object.entries(query ?? {}))
    {
        if (value == null) continue;
        if (Array.isArray(value))
        {
            for (const item of value)
                url.searchParams.append(key + "[]", String(item));
        }
        else
        {
            url.searchParams.set(key, String(value));
        }
    }

    const headers = new Headers({ Accept: "application/json" });
    if (!["GET", "HEAD", "OPTIONS"].includes(method)) headers.set("X-CSRF-Token", csrf.content);
    if (body !== undefined && !(body instanceof FormData)) headers.set("Content-Type", "application/json");

    let response: Response;
    try
    {
        response = await fetch(url, {
            method,
            headers,
            body: body === undefined ? undefined : body instanceof FormData ? body : JSON.stringify(body),
        });
    }
    catch
    {
        throw new ApiError("Не удалось выполнить запрос.");
    }

    const token = response.headers.get("X-CSRF-Token");
    if (token) csrf.content = token;

    const message = `Ошибка HTTP ${response.status}`;
    if (method === "HEAD" || response.status === 204)
    {
        if (!response.ok) throw new ApiError(message, response.status, "http_error");
        return undefined as T;
    }

    const result = await response.json().catch(() => null);
    if (!response.ok)
    {
        throw new ApiError(result?.msg || message, response.status, result?.code || "http_error");
    }
    if (!result || typeof result !== "object" || !("data" in result))
    {
        throw new ApiError("Некорректный ответ сервера.", response.status, "invalid_response");
    }
    return result.data as T;
}
