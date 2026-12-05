<?php

class Book
{
    public int $BookID;
    public string $Title;
    /**
     * Genres
     *
     * @var int[] $Authors
     */
    public array $Authors;
    public string $Description;
    public float $Price;
    public int $StockCount = 0;
    public string $ImagePath;
    /**
     * Genres
     *
     * @var int[] $Genres
     */
    public array $Genres = [];
}
