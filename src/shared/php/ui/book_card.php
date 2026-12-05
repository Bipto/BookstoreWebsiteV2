<?php

require_once '/var/www/shared/ui/carousel.php';
require_once '/var/www/shared/utils/file_utils.php';

class BookCard implements Control
{
    public function __construct(private string $title, private array $authors, private string $imagePath, private string $url, private float $price) {}

    public function render(): string
    {
        $displayImagePath = sanitiseAssetUrl($this->imagePath);
        $displayTitle = htmlspecialchars($this->title);
        $displayUrl = htmlspecialchars($this->url);
        $price = $this->price;
        $displayPrice = number_format($price, 2);

        ob_start();
?>

        <div class='card'>

            <img
                src='<?= $displayImagePath ?>'
                alt='<?= $displayTitle  ?>'>

            <h3>
                <?= $displayTitle ?>
            </h3>


            <?php foreach ($this->authors as $author): ?>
                <?php $displayAuthor = htmlspecialchars($author['name']); ?>
                <p>
                    <?= $displayAuthor ?>
                </p>
            <?php endforeach ?>


            <p class='price'>
                £<?= $displayPrice ?>
            </p>

            <a href='<?= $displayUrl ?>'>
                View more
            </a>

        </div>

<?php
        return ob_get_clean();
    }
}
