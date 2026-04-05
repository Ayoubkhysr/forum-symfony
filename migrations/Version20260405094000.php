<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Schéma initial du module forum WorkHive (utilisateurs, publications, commentaires, votes).
 */
final class Version20260405094000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Forum WorkHive : app_user, publication, commentaire, publication_vote';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, display_name VARCHAR(120) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_88BDF3E9E7927C74 ON app_user (email)');

        $this->addSql('CREATE TABLE publication (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) DEFAULT NULL, body CLOB NOT NULL, created_at DATETIME NOT NULL, author_id INTEGER NOT NULL, CONSTRAINT FK_AF3C6779F675F31B FOREIGN KEY (author_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_AF3C6779F675F31B ON publication (author_id)');

        $this->addSql('CREATE TABLE commentaire (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, created_at DATETIME NOT NULL, publication_id INTEGER NOT NULL, author_id INTEGER NOT NULL, CONSTRAINT FK_67F068BC38B217A7 FOREIGN KEY (publication_id) REFERENCES publication (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_67F068BCF675F31B FOREIGN KEY (author_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_67F068BC38B217A7 ON commentaire (publication_id)');
        $this->addSql('CREATE INDEX IDX_67F068BCF675F31B ON commentaire (author_id)');

        $this->addSql('CREATE TABLE publication_vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, type VARCHAR(255) NOT NULL, publication_id INTEGER NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_51E804A938B217A7 FOREIGN KEY (publication_id) REFERENCES publication (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_51E804A9A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_51E804A938B217A7 ON publication_vote (publication_id)');
        $this->addSql('CREATE INDEX IDX_51E804A9A76ED395 ON publication_vote (user_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_publication_vote_user ON publication_vote (publication_id, user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE publication_vote');
        $this->addSql('DROP TABLE commentaire');
        $this->addSql('DROP TABLE publication');
        $this->addSql('DROP TABLE app_user');
    }
}
