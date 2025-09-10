<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250910222927 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE book ADD isbn VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE book ADD published_at DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE book ADD pages INT DEFAULT NULL');
        $this->addSql('ALTER TABLE book ADD description TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE book ADD rating DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE book ALTER category_id DROP NOT NULL');
        $this->addSql('ALTER TABLE book RENAME COLUMN yes TO title');
        $this->addSql('ALTER TABLE category ADD name VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE category ADD description TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE "user" ADD email VARCHAR(180) NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD username VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE "user" RENAME COLUMN no TO password');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON "user" (email)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649F85E0677 ON "user" (username)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE book DROP isbn');
        $this->addSql('ALTER TABLE book DROP published_at');
        $this->addSql('ALTER TABLE book DROP pages');
        $this->addSql('ALTER TABLE book DROP description');
        $this->addSql('ALTER TABLE book DROP rating');
        $this->addSql('ALTER TABLE book ALTER category_id SET NOT NULL');
        $this->addSql('ALTER TABLE book RENAME COLUMN title TO yes');
        $this->addSql('ALTER TABLE category DROP name');
        $this->addSql('ALTER TABLE category DROP description');
        $this->addSql('DROP INDEX UNIQ_8D93D649E7927C74');
        $this->addSql('DROP INDEX UNIQ_8D93D649F85E0677');
        $this->addSql('ALTER TABLE "user" DROP email');
        $this->addSql('ALTER TABLE "user" DROP username');
        $this->addSql('ALTER TABLE "user" RENAME COLUMN password TO no');
    }
}
