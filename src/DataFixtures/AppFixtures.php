<?php

namespace App\DataFixtures;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Category;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // 1. Créer les catégories
        $categories = [];
        $categoryNames = [
            'Science-Fiction' => 'Romans futuristes et technologiques',
            'Fantasy' => 'Mondes imaginaires et magie', 
            'Romance' => 'Histoires d\'amour et relations',
            'Thriller' => 'Suspense et tension',
            'Biographie' => 'Vies de personnalités',
            'Histoire' => 'Événements historiques',
            'Développement personnel' => 'Amélioration de soi',
            'Informatique' => 'Technologies et programmation',
            'Cuisine' => 'Recettes et gastronomie',
            'Voyage' => 'Guides et récits de voyage'
        ];

        foreach ($categoryNames as $name => $description) {
            $category = new Category();
            $category->setName($name);
            $category->setDescription($description);
            $categories[] = $category;
            $manager->persist($category);
        }

        // 2. Créer les auteurs célèbres
        $authors = [];
        $famousAuthors = [
            ['Isaac Asimov', 'Maître de la science-fiction', '1920-01-02', 'Américain'],
            ['J.K. Rowling', 'Créatrice de Harry Potter', '1965-07-31', 'Britannique'],
            ['Stephen King', 'Roi du thriller et horreur', '1947-09-21', 'Américain'],
            ['Agatha Christie', 'Reine du crime', '1890-09-15', 'Britannique'],
            ['Victor Hugo', 'Géant de la littérature française', '1802-02-26', 'Français'],
            ['George Orwell', 'Visionnaire dystopique', '1903-06-25', 'Britannique'],
            ['Haruki Murakami', 'Réalisme magique japonais', '1949-01-12', 'Japonais'],
            ['Marguerite Yourcenar', 'Première femme à l\'Académie', '1903-06-08', 'Française'],
        ];

        foreach ($famousAuthors as [$name, $bio, $birthDate, $nationality]) {
            $author = new Author();
            $author->setName($name);
            $author->setBiography($bio);
            $author->setBirthDate(new \DateTime($birthDate));
            $author->setNationality($nationality);
            $authors[] = $author;
            $manager->persist($author);
        }

        // Ajouter quelques auteurs générés par Faker
        for ($i = 0; $i < 12; $i++) {
            $author = new Author();
            $author->setName($faker->name());
            $author->setBiography($faker->realText(200));
            $author->setBirthDate($faker->dateTimeBetween('-80 years', '-30 years'));
            $author->setNationality($faker->randomElement([
                'Français', 'Américain', 'Britannique', 'Italien', 'Espagnol', 'Allemand', 'Japonais'
            ]));
            $authors[] = $author;
            $manager->persist($author);
        }

        // 3. Créer des livres célèbres + livres générés
        $famousBooks = [
            ['Fondation', '978-2-07-029552-3', '1951-05-01', 244, 'Premier tome de la saga Fondation', 4.5],
            ['1984', '978-2-07-036822-5', '1949-06-08', 376, 'Dystopie totalitaire prophétique', 4.7],
            ['Le Seigneur des Anneaux', '978-2-07-061217-5', '1954-07-29', 1216, 'Épopée fantasy légendaire', 4.8],
            ['Dune', '978-2-266-11026-6', '1965-08-01', 688, 'Space opera épique sur la planète Arrakis', 4.6],
            ['Les Misérables', '978-2-07-041108-1', '1862-03-30', 1488, 'Roman social de Victor Hugo', 4.4],
            ['Cent ans de solitude', '978-2-02-002953-8', '1967-05-30', 417, 'Réalisme magique de García Márquez', 4.3],
        ];

        $books = [];
        foreach ($famousBooks as $i => [$title, $isbn, $date, $pages, $desc, $rating]) {
            $book = new Book();
            $book->setTitle($title);
            $book->setIsbn($isbn);
            $book->setPublishedAt(new \DateTime($date));
            $book->setPages($pages);
            $book->setDescription($desc);
            $book->setRating($rating);
            $book->setCategory($faker->randomElement($categories));
            
            // Associer 1-3 auteurs
            $numAuthors = $faker->numberBetween(1, 3);
            $bookAuthors = $faker->randomElements($authors, $numAuthors);
            foreach ($bookAuthors as $author) {
                $book->addAuthor($author);
            }
            
            $books[] = $book;
            $manager->persist($book);
        }

        // Générer 40 livres supplémentaires avec Faker
        for ($i = 0; $i < 40; $i++) {
            $book = new Book();
            $book->setTitle($faker->sentence(3, true));
            $book->setIsbn($faker->isbn13());
            $book->setPublishedAt($faker->dateTimeBetween('-50 years', 'now'));
            $book->setPages($faker->numberBetween(100, 800));
            $book->setDescription($faker->realText($faker->numberBetween(100, 300)));
            $book->setRating($faker->randomFloat(1, 1, 5));
            $book->setCategory($faker->randomElement($categories));
            
            // 1-2 auteurs par livre
            $numAuthors = $faker->numberBetween(1, 2);
            $bookAuthors = $faker->randomElements($authors, $numAuthors);
            foreach ($bookAuthors as $author) {
                $book->addAuthor($author);
            }
            
            $books[] = $book;
            $manager->persist($book);
        }

        // 4. Créer des utilisateurs
        $users = [];
        for ($i = 0; $i < 8; $i++) {
            $user = new User();
            $user->setUsername($faker->userName());
            $user->setEmail($faker->unique()->email());
            $user->setPassword(password_hash('password', PASSWORD_BCRYPT)); // Mot de passe simple pour test
            
            // Ajouter des livres favoris (2-8 livres par utilisateur)
            $favoriteBooks = $faker->randomElements($books, $faker->numberBetween(2, 8));
            foreach ($favoriteBooks as $book) {
                $user->addFavoriteBook($book);
            }
            
            $users[] = $user;
            $manager->persist($user);
        }

        // Sauvegarder tout
        $manager->flush();

        echo "✅ Fixtures chargées avec succès !\n";
        echo "📚 " . count($categories) . " catégories créées\n";
        echo "👥 " . count($authors) . " auteurs créés\n"; 
        echo "📖 " . count($books) . " livres créés\n";
        echo "🧑‍💻 " . count($users) . " utilisateurs créés\n";
    }
}