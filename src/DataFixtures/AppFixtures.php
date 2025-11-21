<?php

namespace App\DataFixtures;

use App\Entity\Ecommerce\Inventory;
use App\Entity\Ecommerce\Order;
use App\Entity\Ecommerce\OrderItem;
use App\Entity\Library\Author;
use App\Entity\Library\Book;
use App\Entity\Library\Category;
use App\Entity\Library\Publisher;
use App\Entity\Library\Review;
use App\Entity\User\User;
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

        // 2. Créer les auteurs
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

        // 3. Créer les éditeurs (Publishers)
        $publishers = [];
        $publisherNames = ['Gallimard', 'Hachette', 'Penguin', 'HarperCollins', 'Simon & Schuster', 'Flammarion', 'Albin Michel'];
        
        foreach ($publisherNames as $name) {
            $publisher = new Publisher();
            $publisher->setName($name);
            $publisher->setAddress($faker->address());
            $publisher->setWebsite($faker->url());
            $publisher->setFoundedYear($faker->numberBetween(1800, 2000));
            $publisher->setCountry($faker->country());
            $publishers[] = $publisher;
            $manager->persist($publisher);
        }

        // 4. Créer des livres
        $famousBooks = [
            ['Fondation', '978-2-07-029552-3', '1951-05-01', 244, 'Premier tome de la saga Fondation', 4.5],
            ['1984', '978-2-07-036822-5', '1949-06-08', 376, 'Dystopie totalitaire prophétique', 4.7],
            ['Le Seigneur des Anneaux', '978-2-07-061217-5', '1954-07-29', 1216, 'Épopée fantasy légendaire', 4.8],
            ['Dune', '978-2-266-11026-6', '1965-08-01', 688, 'Space opera épique sur la planète Arrakis', 4.6],
            ['Les Misérables', '978-2-07-041108-1', '1862-03-30', 1488, 'Roman social de Victor Hugo', 4.4],
            ['Cent ans de solitude', '978-2-02-002953-8', '1967-05-30', 417, 'Réalisme magique de García Márquez', 4.3],
        ];

        $books = [];
        
        // Helper pour créer un livre
        $createBook = function($title, $isbn, $date, $pages, $desc, $rating) use ($manager, $faker, $categories, $authors, $publishers, &$books) {
            $book = new Book();
            $book->setTitle($title);
            $book->setIsbn($isbn);
            $book->setPublishedAt(new \DateTime($date));
            $book->setPages($pages);
            $book->setDescription($desc);
            $book->setRating($rating);
            $book->setCategory($faker->randomElement($categories));
            $book->setPublisher($faker->randomElement($publishers));
            
            $numAuthors = $faker->numberBetween(1, 3);
            $bookAuthors = $faker->randomElements($authors, $numAuthors);
            foreach ($bookAuthors as $author) {
                $book->addAuthor($author);
            }
            
            $books[] = $book;
            $manager->persist($book);

            // Créer l'inventaire pour ce livre
            $inventory = new Inventory();
            $inventory->setBook($book);
            $inventory->setQuantity($faker->numberBetween(0, 100));
            $inventory->setReservedQuantity(0);
            $inventory->setMinThreshold(5);
            $inventory->setPrice($faker->randomFloat(2, 10, 50));
            if ($faker->boolean(20)) {
                $inventory->setSalePrice($faker->randomFloat(2, 5, 9));
            }
            $manager->persist($inventory);
        };

        foreach ($famousBooks as [$title, $isbn, $date, $pages, $desc, $rating]) {
            $createBook($title, $isbn, $date, $pages, $desc, $rating);
        }

        for ($i = 0; $i < 40; $i++) {
            $createBook(
                $faker->sentence(3, true),
                $faker->isbn13(),
                $faker->dateTimeBetween('-50 years', 'now')->format('Y-m-d'),
                $faker->numberBetween(100, 800),
                $faker->realText($faker->numberBetween(100, 300)),
                $faker->randomFloat(1, 1, 5)
            );
        }

        // 5. Créer des utilisateurs
        $users = [];
        for ($i = 0; $i < 10; $i++) {
            $user = new User();
            $user->setUsername($faker->userName());
            $user->setFirstName($faker->firstName()); 
            $user->setLastName($faker->lastName());  
            $user->setEmail($faker->unique()->email());
            $user->setPassword(password_hash('password', PASSWORD_BCRYPT));
            $user->setRoles(['ROLE_USER']);

            $favoriteBooks = $faker->randomElements($books, $faker->numberBetween(0, 5));
            foreach ($favoriteBooks as $book) {
                $user->addFavoriteBook($book);
            }
            
            $users[] = $user;
            $manager->persist($user);
        }

        // Admin
        $admin = new User();
        $admin->setUsername('admin');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setEmail('admin@example.com');
        $admin->setPassword(password_hash('admin123', PASSWORD_BCRYPT));
        $admin->setRoles(['ROLE_ADMIN']);
        $manager->persist($admin);

        // 6. Créer des Reviews
        foreach ($books as $book) {
            $numReviews = $faker->numberBetween(0, 5);
            for ($j = 0; $j < $numReviews; $j++) {
                $review = new Review();
                $review->setBook($book);
                $review->setUser($faker->randomElement($users));
                $review->setRating($faker->numberBetween(1, 5));
                $review->setComment($faker->realText(100));
                $manager->persist($review);
            }
        }

        // 7. Créer des Commandes (Orders)
        foreach ($users as $user) {
            $numOrders = $faker->numberBetween(0, 3);
            for ($k = 0; $k < $numOrders; $k++) {
                $order = new Order();
                $order->setUser($user);
                $order->setStatus($faker->randomElement(['pending', 'confirmed', 'shipped', 'delivered', 'cancelled']));
                $order->setShippingAddress($faker->address());
                $order->setNotes($faker->boolean(30) ? $faker->sentence() : null);
                
                // Ajouter des items à la commande
                $numItems = $faker->numberBetween(1, 5);
                $orderBooks = $faker->randomElements($books, $numItems);
                
                foreach ($orderBooks as $book) {
                    $orderItem = new OrderItem();
                    $orderItem->setBook($book);
                    $orderItem->setQuantity($faker->numberBetween(1, 3));
                    // Prix unitaire au moment de la commande (simulé)
                    $orderItem->setUnitPrice((string)$faker->randomFloat(2, 10, 50));
                    
                    $order->addOrderItem($orderItem);
                    $manager->persist($orderItem);
                }
                
                $manager->persist($order);
            }
        }

        $manager->flush();

        echo "✅ Fixtures complètes chargées avec succès !\n";
    }
}
