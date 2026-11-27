import { auth, type AuthLoginBody } from "./api.generated.js";

export function initAuth(): void
{
    const form = document.querySelector<HTMLFormElement>("#auth-form");
    const logout = document.querySelector<HTMLButtonElement>("#logout");
    const message = document.querySelector<HTMLElement>("#global-message");

    function showError(error: unknown): void
    {
        if (!message) return;
        message.textContent = error instanceof Error ? error.message : "Не удалось выполнить действие.";
        message.hidden = false;
    }

    async function submit(button: HTMLButtonElement, action: () => Promise<unknown>): Promise<void>
    {
        button.disabled = true;
        if (message) message.hidden = true;
        try
        {
            await action();
            location.assign("/");
        }
        catch (error)
        {
            showError(error);
            button.disabled = false;
        }
    }

    form?.addEventListener("submit", event =>
    {
        event.preventDefault();
        const button = form.querySelector<HTMLButtonElement>('button[type="submit"]')!;
        if (button.disabled) return;
        const data = new FormData(form);
        const body: AuthLoginBody = {
            login: String(data.get("login")),
            password: String(data.get("password")),
        };
        void submit(button, () => form.dataset.mode === "register"
            ? auth.register({ ...body, email: String(data.get("email")) })
            : auth.login(body));
    });

    logout?.addEventListener("click", () =>
    {
        void submit(logout, () => auth.logout());
    });
}
