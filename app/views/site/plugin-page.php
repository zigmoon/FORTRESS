<?php
/** @var string $title */
/** @var string $content */
?>
<article class="content-article">
    <div class="container article-inner">
        <header class="article-head">
            <h1><?= e($title) ?></h1>
        </header>
        <div class="prose article-body">
            <?= $content ?>
        </div>
    </div>
</article>
