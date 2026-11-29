<h1>Управление центром</h1>
<p class="muted">Добавляйте игры, залы и сеансы. Время сеансов — московское.</p>
<nav class="admin__nav">
	<a href="#admin-games">Игры</a>
	<a href="#admin-zones">Залы</a>
	<a href="#admin-sessions">Сеансы</a>
	<a href="#admin-tickets">Билеты</a>
</nav>
<section class="admin__section" id="admin-games">
	<h2>Игры</h2>
	<div class="admin__list" id="admin-game-list"></div>
	<form method="post" class="editor" id="game-form">
		<h3>Новая игра</h3>
		<input type="hidden" name="id">
		<input type="hidden" name="image_url">
		<label>Название<input name="title" maxlength="120" required></label>
		<label>Описание<textarea name="description" maxlength="5000" rows="3" required></textarea></label>
		<div class="editor__grid">
			<label>
				<span>Режим</span>
				<select name="booking_mode">
					<option value="open">Открытый</option>
					<option value="private">Закрытый</option>
				</select>
			</label>
			<label><span>Длительность, мин.</span><input name="duration_minutes" type="number" min="10" max="240" value="60" required></label>
			<label><span>Минимум игроков</span><input name="min_players" type="number" min="1" max="100" value="1" required></label>
			<label><span>Максимум игроков</span><input name="max_players" type="number" min="1" max="100" value="8" required></label>
			<label><span>Цена, ₽</span><input name="price" type="number" min="0.01" max="100000" step="0.01" required></label>
		</div>
		<label>Изображение<input name="image" type="file" accept="image/png,image/jpeg,image/webp"></label>
		<div class="editor__preview" id="game-image-preview" hidden>
			<img src="" alt="">
		</div>
		<p class="muted">Можно загрузить PNG, JPG или WEBP до 5 МБ.</p>
		<label class="editor__check"><input type="checkbox" name="is_active" checked> Активна</label>
		<div class="editor__actions"><button>Сохранить</button><button type="reset" class="button--secondary">Новая игра</button></div>
	</form>
</section>
<section class="admin__section" id="admin-zones">
	<h2>Залы</h2>
	<div class="admin__list" id="admin-zone-list"></div>
	<form method="post" class="editor" id="zone-form">
		<h3>Новый зал</h3>
		<input type="hidden" name="id">
		<div class="editor__grid">
			<label>Название<input name="name" maxlength="100" required></label>
			<label>Вместимость<input name="capacity" type="number" min="1" max="100" value="8" required></label>
		</div>
		<label class="editor__check"><input type="checkbox" name="is_active" checked> Активен</label>
		<div class="editor__actions"><button>Сохранить</button><button type="reset" class="button--secondary">Новый зал</button></div>
	</form>
</section>
<section class="admin__section" id="admin-sessions">
	<h2>Сеансы</h2>
	<div class="admin__list" id="admin-session-list"></div>
	<form method="post" class="editor" id="session-form">
		<h3>Новый сеанс</h3>
		<input type="hidden" name="id">
		<div class="editor__grid">
			<label>Игра<select name="game_id" required></select></label>
			<label>Зал<select name="zone_id" required></select></label>
			<label>Начало (МСК)<input type="datetime-local" name="starts_at" required></label>
		</div>
		<p class="muted">Длительность, режим, вместимость и стоимость берутся из настроек игры.</p>
		<div class="editor__actions"><button>Сохранить</button><button type="reset" class="button--secondary">Новый сеанс</button></div>
	</form>
</section>
<section class="admin__section" id="admin-tickets">
	<h2>Билеты</h2>
	<form method="post" class="editor" id="check-in-form">
		<label>Код билета<input name="code" required maxlength="36" placeholder="UUID билета"></label>
		<p class="muted">Билет можно учесть один раз во время соответствующего сеанса.</p>
		<div class="editor__actions"><button>Отметить посещение</button></div>
		<p id="check-in-result" hidden></p>
	</form>
</section>