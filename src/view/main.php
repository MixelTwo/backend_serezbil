<section class="intro">
	<h1>Игры и сеансы VR-центра</h1>
	<p>Выбирайте игру, подходящее время и количество участников. Приходите самостоятельно или бронируйте весь сеанс для своей компании.</p>
	<a href="/rules.html">Как проходит бронирование</a>
</section>
<div class="booking-modes">
	<section class="booking-modes__item">
		<h2>Открытый сеанс</h2>
		<p>Забронируйте одно или несколько мест. Стоимость зависит от количества участников.</p>
	</section>
	<section class="booking-modes__item">
		<h2>Закрытый сеанс</h2>
		<p>Весь сеанс только для вашей компании. Цена фиксирована в пределах допустимого числа участников.</p>
	</section>
</div>
<section class="catalog">
	<h2>Игры</h2>
	<div id="games" class="catalog__games">
		<p>Загрузка…</p>
	</div>
	<h2>Расписание</h2>
	<form id="schedule-filter" class="filters">
		<label>Игра<select name="game_id">
				<option value="">Все игры</option>
			</select></label>
		<label>Дата<input type="date" name="date"></label>
		<div class="filters__actions">
			<button>Показать</button>
			<button type="button" id="schedule-reset" class="button--secondary">Сбросить</button>
		</div>
	</form>
	<p class="muted">Время московское. Стоимость указана за место или за весь закрытый сеанс.</p>
	<div id="sessions" class="session-list">
		<p>Загрузка…</p>
	</div>
</section>