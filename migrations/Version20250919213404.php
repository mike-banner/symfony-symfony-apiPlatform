<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250919213404 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE author ADD death_date DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE author ADD website VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE author ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE author ADD updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
        $this->addSql('ALTER TABLE library_user ADD roles JSON NOT NULL');
        $this->addSql('ALTER TABLE library_user ADD first_name VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE library_user ADD last_name VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE library_user ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE library_user DROP roles');
        $this->addSql('ALTER TABLE library_user DROP first_name');
        $this->addSql('ALTER TABLE library_user DROP last_name');
        $this->addSql('ALTER TABLE library_user DROP created_at');
        $this->addSql('ALTER TABLE author DROP death_date');
        $this->addSql('ALTER TABLE author DROP website');
        $this->addSql('ALTER TABLE author DROP created_at');
        $this->addSql('ALTER TABLE author DROP updated_at');
    }
}
