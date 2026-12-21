<?php
$categories = ['' => 'All categories'];
foreach ($data['categories'] as $entry) {
    $categories[$entry['slug']] = $entry['name'];
}
$languages = ['' => 'All languages'];
foreach ($data['languages'] as $language) {
    $languages[$language] = $language;
}
// Preserve a bookmarked language even when its last copy has sold.
if (isset($filters['language'])) {
    $languages[$filters['language']] = $filters['language'];
}
$selectors = [
    'category' => ['Category', $categories, $category['slug'] ?? ''],
    'condition' => ['Condition', ['' => 'Any condition', 'new' => 'New', 'used' => 'Used'], $filters['condition'] ?? ''],
    'language' => ['Language', $languages, $filters['language'] ?? ''],
    'sort' => ['Sort by', ['newest' => 'Newest first', 'oldest' => 'Oldest first',
        'price_asc' => 'Lowest price', 'price_desc' => 'Highest price'], $filters['sort'] ?? 'newest'],
];
?>
<form method="get" action="/books" role="search" class="mb-9 rounded-3xl bg-[#e6ecdf] p-4 sm:p-6">
    <?php require __DIR__ . '/search.php'; ?>
    <div class="my-5 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
        <?php foreach ($selectors as $field => [$label, $options, $selected]): ?>
            <label class="min-w-0 text-sm font-semibold"><?= $label ?>
                <select name="<?= $field ?>" class="mt-2 block h-12 w-full rounded-lg border border-forest/40 bg-white px-2 font-normal">
                    <?php foreach ($options as $value => $text): ?>
                        <option value="<?= $escape((string) $value) ?>" <?= (string) $value === $selected ? 'selected' : '' ?>><?= $escape($text) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endforeach ?>
        <?php foreach (['min' => 'Min price', 'max' => 'Max price'] as $key => $label): ?>
            <div>
                <label class="mb-2 block text-sm font-semibold" for="<?= $key ?>"><?= $label ?> (BHD)</label>
                <input class="h-12" type="text" inputmode="decimal" name="<?= $key ?>" id="<?= $key ?>"
                    maxlength="11" pattern="[0-9]{1,7}([.][0-9]{1,3})?" placeholder="<?= $key === 'min' ? '0.000' : 'Any' ?>"
                    value="<?= $escape($filters[$key] ?? '') ?>"
                    <?= isset($data['errors'][$key]) ? 'aria-invalid="true" aria-describedby="' . $key . '-error"' : '' ?>>
                <?php if (isset($data['errors'][$key])): ?>
                    <p class="error" role="alert" id="<?= $key ?>-error"><?= $escape($data['errors'][$key]) ?></p>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
    <div class="flex flex-wrap items-center gap-5">
        <button class="btn small">Apply filters</button>
        <a class="link text-sm" href="/books">Clear all</a>
    </div>
</form>
