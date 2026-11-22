export interface User
{
    id: number;
    login: string;
    email: string;
    role: "user" | "admin";
}

interface AppConfig
{
    page: string;
    user: User | null;
    params: Record<string, unknown> | [];
}

const element = document.querySelector<HTMLScriptElement>("#app-config");
const csrfMeta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');

if (!element?.textContent || !csrfMeta)
{
    throw new Error("Конфигурация приложения не найдена.");
}

export const config: AppConfig = JSON.parse(element.textContent);
export const csrf = csrfMeta;
