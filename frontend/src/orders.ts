import { orders, tickets, type OrdersListResponseItem } from "./api.generated.js";
import { money, moscowDate, node } from "./catalog.js";

const statusNames: Record<OrdersListResponseItem["status"], string> = {
    pending: "Ожидает оплаты", paid: "Оплачен", cancelled: "Отменён",
    expired: "Срок брони истёк", refunded: "Возврат выполнен",
};

export function initOrders(): void
{
    const list = document.querySelector<HTMLElement>("#orders-list")!;
    const refresh = document.querySelector<HTMLButtonElement>("#orders-refresh")!;
    if (!list || !refresh) return;
    let busy = false;
    let clocks: (() => void)[] = [];

    function card(order: OrdersListResponseItem): HTMLElement
    {
        const item = node("article");
        const heading = node("div");
        heading.className = "orders__heading";
        const status = node("strong", statusNames[order.status]);
        heading.append(node("h2", `Заказ №${order.id} · ${order.game_title}`), status);
        item.append(heading, node("p", `${moscowDate(order.starts_at)} · ${order.zone_name}`),
            node("p", `${order.booking_mode === "open" ? "Открытый" : "Закрытый"} сеанс · Участников: ${order.participants}`),
            node("strong", `Итого: ${money(order.total_minor)}`));
        const actions = node("div");
        actions.className = "editor__actions";
        const message = node("p");
        message.hidden = true;
        const pay = node("button", "Оплатить");
        const hasUsedTickets = order.tickets.some(ticket => ticket.status === "used");
        const cancel = node("button", order.status === "paid" ? "Отменить и оформить возврат" : "Отменить бронь");
        cancel.className = "button--secondary";
        const remaining = node("p");
        remaining.className = "muted";

        if (order.status === "pending") actions.append(pay, cancel);
        else if (order.status === "paid" && !hasUsedTickets) actions.append(cancel);
        else if (order.status === "paid")
            item.append(node("p", "Возврат недоступен: хотя бы один билет уже учтён."));
        if (order.status === "pending") item.append(remaining);
        if (actions.childElementCount) item.append(actions);
        item.append(message);

        function tick(): void
        {
            const now = Date.now();
            const left = Math.max(0, Math.ceil((new Date(order.expires_at).getTime() - now) / 1000));
            const future = now < new Date(order.starts_at).getTime();
            if (order.status === "pending")
            {
                remaining.textContent = left ? `Осталось ${Math.floor(left / 60)}:${String(left % 60).padStart(2, "0")}` : "Срок брони истёк";
                status.textContent = left ? statusNames.pending : statusNames.expired;
                pay.disabled = busy || !left || !future;
                cancel.disabled = pay.disabled;
            }
            else if (order.status === "paid") cancel.disabled = busy || !future || hasUsedTickets;
        }
        clocks.push(tick);
        tick();

        async function change(action: () => Promise<unknown>): Promise<void>
        {
            if (busy) return;
            busy = true;
            refresh.disabled = true;
            clocks.forEach(update => update());
            message.hidden = true;
            try
            {
                await action();
                await load();
            }
            catch (error)
            {
                message.textContent = error instanceof Error ? error.message : "Не удалось выполнить действие.";
                message.hidden = false;
            }
            finally
            {
                busy = false;
                refresh.disabled = false;
                clocks.forEach(update => update());
            }
        }
        pay.addEventListener("click", () =>
        {
            if (confirm(`Оплатить ${money(order.total_minor)}?`))
                void change(() => orders.pay({ id: order.id }));
        });
        cancel.addEventListener("click", () =>
        {
            if (confirm(order.status === "paid" ? "Отменить заказ и оформить возврат?" : "Отменить бронь?"))
                void change(() => orders.cancel({ id: order.id }));
        });

        if (order.tickets.length)
        {
            const ticketList = node("ul");
            ticketList.className = "orders__tickets";
            for (const ticket of order.tickets)
            {
                const row = node("li");
                const label = ticket.status === "used" ? "Использован" : ticket.status === "void" ? "Аннулирован" : "Не использован";
                row.append(node("strong", `Билет ${ticket.number} · ${label}`), node("code", ticket.code));
                if (ticket.checked_in_at) row.append(node("small", moscowDate(ticket.checked_in_at)));
                ticketList.append(row);
            }
            item.append(node("h3", "Электронные билеты"), ticketList);
        }
        return item;
    }

    async function load(): Promise<void>
    {
        const items = await orders.list() ?? [];
        clocks = [];
        list.replaceChildren();
        if (!items.length) list.append(node("p", "У вас пока нет заказов."));
        else for (const item of items) list.append(card(item));
    }

    async function reload(): Promise<void>
    {
        if (busy) return;
        busy = true;
        refresh.disabled = true;
        clocks.forEach(update => update());
        try { await load(); }
        catch (error)
        {
            clocks = [];
            list.replaceChildren(node("p", error instanceof Error ? error.message : "Не удалось загрузить заказы."));
        }
        finally
        {
            busy = false;
            refresh.disabled = false;
            clocks.forEach(update => update());
        }
    }
    refresh.addEventListener("click", () => void reload());
    setInterval(() => clocks.forEach(update => update()), 1000);
    void reload();
}

export function initCheckIn(): void
{
    const form = document.querySelector<HTMLFormElement>("#check-in-form");
    if (!form) return;
    const result = document.querySelector<HTMLElement>("#check-in-result")!;
    const button = form.querySelector("button")!;
    form.addEventListener("submit", async event =>
    {
        event.preventDefault();
        if (button.disabled) return;
        button.disabled = true;
        result.hidden = true;
        try
        {
            const ticket = await tickets.checkIn({ code: String(new FormData(form).get("code")).trim() });
            if (!ticket) throw new Error("Не получены данные билета.");
            result.textContent = `Посещение отмечено: ${ticket.game_title}, ${ticket.zone_name}. Заказ №${ticket.order_id}, билет ${ticket.number}, пользователь ${ticket.login}.`;
            result.className = "notice";
            form.reset();
        }
        catch (error)
        {
            result.textContent = error instanceof Error ? error.message : "Не удалось учесть билет.";
            result.className = "notice notice--error";
        }
        finally
        {
            result.hidden = false;
            button.disabled = false;
        }
    });
}
