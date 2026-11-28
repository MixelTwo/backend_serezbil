import { games, sessions, type GamesListResponseItem, type SessionsListQuery } from "./api.generated.js";

export const money = (minor: number) => new Intl.NumberFormat("ru-RU", {
    style: "currency", currency: "RUB", maximumFractionDigits: 2,
}).format(minor / 100);

export const moscowDate = (date: string) => new Intl.DateTimeFormat("ru-RU", {
    dateStyle: "medium", timeStyle: "short", timeZone: "Europe/Moscow",
}).format(new Date(date));

export function node<K extends keyof HTMLElementTagNameMap>(tag: K, text = ""): HTMLElementTagNameMap[K]
{
    const element = document.createElement(tag);
    element.textContent = text;
    return element;
}

function gameCard(game: GamesListResponseItem, onFilter: () => void): HTMLElement
{
    const card = node("article");
    if (game.image_url)
    {
        const image = document.createElement("img");
        image.src = game.image_url;
        image.alt = game.title;
        image.loading = "lazy";
        card.append(image);
    }
    card.append(node("h3", game.title), node("p", game.description),
        node("p", `${game.booking_mode === "open" ? "Открытая" : "Закрытая"} · ${game.duration_minutes} мин. · ${game.min_players}–${game.max_players} игроков`));
    const filter = node("button", "Сеансы игры");
    filter.type = "button";
    filter.className = "button--secondary";
    filter.addEventListener("click", onFilter);
    card.append(filter);
    return card;
}

export function initCatalog(): void
{
    const gameList = document.querySelector<HTMLElement>("#games")!;
    const sessionList = document.querySelector<HTMLElement>("#sessions")!;
    const form = document.querySelector<HTMLFormElement>("#schedule-filter")!;
    if (!gameList || !sessionList || !form) return;

    const select = form.elements.namedItem("game_id") as HTMLSelectElement;
    const date = form.elements.namedItem("date") as HTMLInputElement;
    const button = form.querySelector("button")!;
    const reset = document.querySelector<HTMLButtonElement>("#schedule-reset");

    async function loadSessions(): Promise<void>
    {
        button.disabled = true;
        if (reset) reset.disabled = true;
        sessionList.replaceChildren(node("p", "Загрузка…"));
        const query: SessionsListQuery = {};
        if (select.value) query.game_id = Number(select.value);
        if (date.value) query.date = date.value;
        try
        {
            const items = await sessions.list(query) ?? [];
            sessionList.replaceChildren();
            if (!items.length) sessionList.append(node("p", "Подходящих сеансов нет."));
            for (const item of items)
            {
                const card = node("article");
                const info = node("div");
                info.append(node("h3", item.game_title), node("p", `${moscowDate(item.starts_at)} · ${item.zone_name}`));
                const privateSession = item.booking_mode === "private";
                const details = node("div");
                details.append(node("strong", `${money(item.price_minor)} ${privateSession ? "за сеанс" : "за место"}`),
                    node("p", item.available === 0 ? "Нет свободных мест" : privateSession
                        ? `Свободен · ${item.min_players}–${item.capacity} игроков`
                        : `Свободных мест: ${item.available} из ${item.capacity}`));
                card.append(info, details);
                sessionList.append(card);
            }
        }
        catch (error)
        {
            sessionList.replaceChildren(node("p", error instanceof Error ? error.message : "Не удалось загрузить расписание."));
        }
        finally
        {
            button.disabled = false;
            if (reset) reset.disabled = false;
        }
    }

    async function loadGames(): Promise<void>
    {
        try
        {
            const items = await games.list() ?? [];
            gameList.replaceChildren();
            if (!items.length) gameList.append(node("p", "Пока нет игр."));
            for (const game of items)
            {
                select.add(new Option(game.title, String(game.id)));
                gameList.append(gameCard(game, () =>
                {
                    if (button.disabled) return;
                    select.value = String(game.id);
                    date.value = "";
                    form.scrollIntoView({ block: "start" });
                    void loadSessions();
                }));
            }
        }
        catch (error)
        {
            gameList.replaceChildren(node("p", error instanceof Error ? error.message : "Не удалось загрузить игры."));
        }
    }

    form.addEventListener("submit", event =>
    {
        event.preventDefault();
        if (!button.disabled) void loadSessions();
    });
    reset?.addEventListener("click", () =>
    {
        if (button.disabled) return;
        select.value = "";
        date.value = "";
        void loadSessions();
    });
    void loadGames();
    void loadSessions();
}
