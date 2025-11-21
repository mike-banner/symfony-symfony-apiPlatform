<?php

namespace App\Tests\Unit\Entity\Library;

use App\Entity\Library\Author;
use App\Entity\Library\Book;
use App\Entity\Library\Publisher;
use PHPUnit\Framework\TestCase;

class BookTest extends TestCase
{
    public function testBookCreate(): void
    {
        $book = new Book();
        $book->setTitle('Test Book');
        $book->setIsbn('1234567890');
        $book->setPages(200);
        $book->setRating(4.5);

        $this->assertEquals('Test Book', $book->getTitle());
        $this->assertEquals('1234567890', $book->getIsbn());
        $this->assertEquals(200, $book->getPages());
        $this->assertEquals(4.5, $book->getRating());
    }

    public function testBookRelationships(): void
    {
        $book = new Book();
        $author = new Author();
        $author->setName('Test Author');
        
        $publisher = new Publisher();
        $publisher->setName('Test Publisher');

        $book->addAuthor($author);
        $book->setPublisher($publisher);

        $this->assertTrue($book->getAuthors()->contains($author));
        $this->assertEquals($publisher, $book->getPublisher());
    }
}
