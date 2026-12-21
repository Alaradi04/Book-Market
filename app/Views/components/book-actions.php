<?php use BookLoop\Core\Csrf; ?>
<div class="mt-5 flex flex-wrap items-center gap-5">
    <a class="link" href="<?= $path ?>/edit">Edit</a>
    <form action="<?= $path ?>/status" method="post">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="_method" value="PATCH">
        <button class="btn small" name="is_sold" value="<?= $sold ? 0 : 1 ?>">Mark <?= $sold ? 'available' : 'sold' ?></button>
    </form>
    <details>
        <summary class="cursor-pointer text-red-800">Delete</summary>
        <form action="<?= $path ?>" method="post" class="mt-3">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="_method" value="DELETE">
            <p>Remove this copy from the marketplace?</p>
            <button name="confirm" value="yes" class="link text-red-800">Yes, delete this book</button>
        </form>
    </details>
</div>
