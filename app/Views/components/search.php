<div class="flex items-center gap-2 rounded-2xl border border-forest/25 bg-white p-2 shadow-sm">
    <label for="q" class="sr-only">Search by title, author or ISBN</label>
    <svg class="ms-2 hidden shrink-0 sm:block" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>
    </svg>
    <input class="min-w-0 border-0 px-1 text-base" type="search" id="q" name="q" maxlength="255"
           placeholder="Title, author or ISBN" value="<?= $escape($data['filters']['q'] ?? '') ?>">
    <button class="btn small shrink-0" type="submit">Search</button>
</div>
