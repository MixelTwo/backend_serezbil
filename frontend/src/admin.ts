import { games, zones, sessions, type GamesCreateBody, type ZonesCreateBody, type SessionsCreateBody } from "./api.generated.js";
import { money, moscowDate, node } from "./catalog.js";

export function initAdmin(): void
{
    const gameForm = document.querySelector<HTMLFormElement>("#game-form")!;
    const zoneForm = document.querySelector<HTMLFormElement>("#zone-form")!;
    const sessionForm = document.querySelector<HTMLFormElement>("#session-form")!;
    if (!gameForm || !zoneForm || !sessionForm) return;

    const gameList = document.querySelector<HTMLElement>("#admin-game-list")!;
    const zoneList = document.querySelector<HTMLElement>("#admin-zone-list")!;
    const sessionList = document.querySelector<HTMLElement>("#admin-session-list")!;
    const gameSelect = sessionForm.elements.namedItem("game_id") as HTMLSelectElement;
    const zoneSelect = sessionForm.elements.namedItem("zone_id") as HTMLSelectElement;
    const imageField = gameForm.elements.namedItem("image") as HTMLInputElement;
    const imageUrlField = gameForm.elements.namedItem("image_url") as HTMLInputElement;
    const imagePreview = document.querySelector<HTMLElement>("#game-image-preview")!;
    const imagePreviewTag = imagePreview.querySelector("img")!;
    const message = document.querySelector<HTMLElement>("#global-message")!;
    let busy = false;
    let previewObjectUrl = "";

    function showError(error: unknown): void
    {
        message.textContent = error instanceof Error ? error.message : "Не удалось выполнить действие.";
        message.hidden = false;
        message.scrollIntoView({ block: "center" });
    }

    function updatePreview(src = ""): void
    {
        if (previewObjectUrl && previewObjectUrl !== src)
        {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = "";
        }
        imagePreview.hidden = !src;
        if (src) imagePreviewTag.src = src;
        else imagePreviewTag.removeAttribute("src");
    }

    function setForm(form: HTMLFormElement, title: string, values: Record<string, string | number | boolean>): void
    {
        form.querySelector("h3")!.textContent = title;
        for (const [key, value] of Object.entries(values))
        {
            const field = form.elements.namedItem(key) as HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement | null;
            if (!field) continue;
            if (field instanceof HTMLInputElement && field.type === "checkbox") field.checked = Boolean(value);
            else field.value = String(value);
        }
        if (form === gameForm)
        {
            imageField.value = "";
            updatePreview(String(values.image_url ?? ""));
        }
        form.scrollIntoView({ block: "start" });
    }

    function editButton(action: () => void): HTMLButtonElement
    {
        const button = node("button", "Изменить");
        button.className = "button--secondary";
        button.type = "button";
        button.addEventListener("click", () => { if (!busy) action(); });
        return button;
    }

    function row(title: string, description: string, imageUrl = "", ...buttons: HTMLButtonElement[]): HTMLElement
    {
        const item = node("article");
        if (imageUrl)
        {
            const preview = document.createElement("img");
            preview.src = imageUrl;
            preview.alt = title;
            preview.loading = "lazy";
            preview.className = "admin__thumb";
            item.append(preview);
        }
        const info = node("div");
        info.append(node("strong", title), node("p", description));
        const actions = node("div");
        actions.className = "editor__actions";
        actions.append(...buttons);
        item.append(info, actions);
        return item;
    }

    function updateOptions(select: HTMLSelectElement, items: { id: number; label: string }[]): void
    {
        const value = select.value;
        select.replaceChildren(new Option("Выберите…", ""));
        for (const item of items) select.add(new Option(item.label, String(item.id)));
        if (items.some(item => String(item.id) === value)) select.value = value;
    }

    async function load(): Promise<void>
    {
        const [gameItems, zoneItems, sessionItems] = await Promise.all([games.adminList(), zones.list(), sessions.adminList()]);
        gameList.replaceChildren();
        zoneList.replaceChildren();
        sessionList.replaceChildren();
        const activeGames = (gameItems ?? []).filter(game => game.is_active);
        const activeZones = (zoneItems ?? []).filter(zone => zone.is_active);
        updateOptions(gameSelect, activeGames.map(game => ({ id: game.id, label: game.title })));
        updateOptions(zoneSelect, activeZones.map(zone => ({ id: zone.id, label: zone.name })));
        for (const game of gameItems ?? [])
        {
            const edit = editButton(() => setForm(gameForm, `Игра #${game.id}`, {
                id: game.id, title: game.title, description: game.description, booking_mode: game.booking_mode,
                duration_minutes: game.duration_minutes, min_players: game.min_players, max_players: game.max_players,
                price: game.default_price_minor / 100, is_active: game.is_active, image_url: game.image_url ?? "",
            }));
            gameList.append(row(
                game.title,
                `${game.is_active ? "Активна" : "Неактивна"} · ${game.booking_mode === "open" ? "Открытая" : "Закрытая"} · ${game.duration_minutes} мин. · ${money(game.default_price_minor)}`,
                game.image_url ?? "",
                edit,
            ));
        }
        for (const zone of zoneItems ?? [])
        {
            zoneList.append(row(zone.name, `${zone.is_active ? "Активен" : "Неактивен"} · Вместимость: ${zone.capacity}`,
                "",
                editButton(() => setForm(zoneForm, `Зал #${zone.id}`, { id: zone.id, name: zone.name, capacity: zone.capacity, is_active: zone.is_active }))));
        }
        for (const session of sessionItems ?? [])
        {
            const future = session.status === "active" && new Date(session.starts_at).getTime() > Date.now();
            const actions: HTMLButtonElement[] = [];
            if (future)
            {
                const edit = editButton(() =>
                {
                    const parts = new Intl.DateTimeFormat("sv-SE", {
                        year: "numeric", month: "2-digit", day: "2-digit", hour: "2-digit", minute: "2-digit",
                        timeZone: "Europe/Moscow", hourCycle: "h23",
                    }).format(new Date(session.starts_at)).replace(" ", "T");
                    setForm(sessionForm, `Сеанс #${session.id}`, { id: session.id, game_id: session.game_id, zone_id: session.zone_id, starts_at: parts });
                });
                actions.push(edit);
                const cancel = node("button", "Отменить");
                cancel.type = "button";
                cancel.className = "button--secondary";
                cancel.addEventListener("click", () =>
                {
                    if (!busy && confirm("Отменить этот сеанс?")) void run(async () =>
                    {
                        await sessions.cancel({ id: session.id });
                        sessionForm.reset();
                    });
                });
                actions.push(cancel);
            }
            const status = session.status === "cancelled" ? "Отменён" : future ? "Активен" : "Начался или завершён";
            sessionList.append(row(`${session.game_title} · ${session.zone_name}`, `${moscowDate(session.starts_at)} · ${status} · ${money(session.price_minor)}`, "", ...actions));
        }
        for (const list of [gameList, zoneList, sessionList])
            if (!list.childElementCount) list.append(node("p", "Нет записей."));
    }

    async function run(action: () => Promise<unknown>): Promise<void>
    {
        if (busy) return;
        busy = true;
        message.hidden = true;
        const buttons = Array.from(document.querySelectorAll<HTMLButtonElement>(".admin__section button"));
        buttons.forEach(button => button.disabled = true);
        try { await action(); await load(); }
        catch (error) { showError(error); }
        finally { busy = false; buttons.forEach(button => button.disabled = false); }
    }

    async function saveGame(data: FormData, id: number): Promise<void>
    {
        const body: GamesCreateBody = {
            title: String(data.get("title")), description: String(data.get("description")),
            booking_mode: data.get("booking_mode") === "private" ? "private" : "open",
            duration_minutes: Number(data.get("duration_minutes")), min_players: Number(data.get("min_players")),
            max_players: Number(data.get("max_players")), default_price_minor: Math.round(Number(data.get("price")) * 100),
            is_active: data.has("is_active"),
        };
        const file = data.get("image");
        if (file instanceof File && file.name && file.size > 5 * 1024 * 1024)
            throw new Error("Изображение должно весить не более 5 МБ.");
        const game = id ? await games.update({ id }, body) : await games.create(body);
        if (!game) throw new Error("Не получены данные игры.");
        // Если загрузка не удалась, повторная отправка редактирует созданную игру.
        (gameForm!.elements.namedItem("id") as HTMLInputElement).value = String(game.id);
        gameForm!.querySelector("h3")!.textContent = `Игра #${game.id}`;
        imageUrlField.value = game.image_url ?? "";
        if (file instanceof File && file.name)
        {
            try { await games.uploadImage({ id: game.id }, { image: file }); }
            catch (error)
            {
                await load().catch(() => { });
                throw new Error(`Игра сохранена, но изображение не загружено: ${error instanceof Error ? error.message : "ошибка загрузки"}`);
            }
        }
    }

    function bind(form: HTMLFormElement, title: string, save: (data: FormData, id: number) => Promise<unknown>): void
    {
        form.addEventListener("reset", () =>
        {
            form.querySelector("h3")!.textContent = title;
            (form.elements.namedItem("id") as HTMLInputElement).value = "";
            if (form === gameForm)
            {
                imageField.value = "";
                imageUrlField.value = "";
                updatePreview();
            }
        });
        form.addEventListener("submit", event =>
        {
            event.preventDefault();
            const data = new FormData(form);
            void run(async () =>
            {
                await save(data, Number(data.get("id")));
                form.reset();
            });
        });
    }

    imageField.addEventListener("change", () =>
    {
        const file = imageField.files?.[0];
        if (!file) updatePreview(imageUrlField.value);
        else
        {
            updatePreview(URL.createObjectURL(file));
            previewObjectUrl = imagePreviewTag.src;
        }
    });

    bind(gameForm, "Новая игра", saveGame);
    bind(zoneForm, "Новый зал", (data, id) =>
    {
        const body: ZonesCreateBody = { name: String(data.get("name")), capacity: Number(data.get("capacity")), is_active: data.has("is_active") };
        return id ? zones.update({ id }, body) : zones.create(body);
    });
    bind(sessionForm, "Новый сеанс", (data, id) =>
    {
        const body: SessionsCreateBody = { game_id: Number(data.get("game_id")), zone_id: Number(data.get("zone_id")), starts_at: String(data.get("starts_at")) };
        return id ? sessions.update({ id }, body) : sessions.create(body);
    });

    void run(async () => { });
}
