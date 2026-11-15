<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\DoctrineOrm\Tests;

use GalacticShrine\Ender\DoctrineDbal\ConnectionFactory;
use GalacticShrine\Ender\DoctrineOrm\EntityManagerFactory;
use GalacticShrine\Ender\DoctrineOrm\Tests\Fixtures\Article;
use GalacticShrine\Ender\DoctrineOrm\Tests\Fixtures\Author;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\OptimisticLockException;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Fixtures/Author.php';
require_once __DIR__ . '/Fixtures/Article.php';

final class EntityManagerFactoryTest extends TestCase
{
    public function testPersistenceRelationsLazyLoadingUpdatesAndDeletion(): void
    {
        $Connection = ConnectionFactory::Create(['driver' => 'pdo_sqlite', 'memory' => true]);
        $Manager = EntityManagerFactory::Create($Connection, [__DIR__ . '/Fixtures']);
        self::assertSame([], $Connection->createSchemaManager()->listTableNames());
        self::assertTrue($Manager->getConfiguration()->isNativeLazyObjectsEnabled());
        (new SchemaTool($Manager))->createSchema($Manager->getMetadataFactory()->getAllMetadata());
        $Article = new Article('Bonjour', new Author('Luna'));
        $Manager->persist($Article);
        $Manager->flush();
        $Id = $Article->Id;
        $Manager->clear();
        $Loaded = $Manager->find(Article::class, $Id);
        self::assertSame('Bonjour', $Loaded->Title);
        self::assertTrue((new \ReflectionClass(Author::class))->isUninitializedLazyObject($Loaded->Author));
        self::assertSame('Luna', $Loaded->Author->Name);
        $Loaded->Title = 'Bonsoir';
        $Manager->flush();
        $Manager->clear();
        self::assertSame('Bonsoir', $Manager->getRepository(Article::class)->findOneBy(['Title' => 'Bonsoir'])->Title);
        $Manager->remove($Manager->find(Article::class, $Id));
        $Manager->flush();
        self::assertNull($Manager->find(Article::class, $Id));
    }

    public function testOptimisticLockRefusesAnOldEditor(): void
    {
        $Connection = ConnectionFactory::Create(['driver' => 'pdo_sqlite', 'memory' => true]);
        $A = EntityManagerFactory::Create($Connection, [__DIR__ . '/Fixtures']);
        (new SchemaTool($A))->createSchema($A->getMetadataFactory()->getAllMetadata());
        $Article = new Article('first', new Author('author'));
        $A->persist($Article); $A->flush();
        $B = EntityManagerFactory::Create($Connection, [__DIR__ . '/Fixtures']);
        $Stale = $B->find(Article::class, $Article->Id);
        $Article->Title = 'winner'; $A->flush();
        $Stale->Title = 'lost';
        try { $B->flush(); self::fail('Stale entity accepted'); }
        catch (OptimisticLockException) {
            self::assertSame('winner', $Connection->fetchOne('SELECT Title FROM ender_test_articles WHERE Id = ?', [$Article->Id]));
        }
    }

    public function testRollbackAndInvalidMappingPaths(): void
    {
        $Connection = ConnectionFactory::Create(['driver' => 'pdo_sqlite', 'memory' => true]);
        foreach ([[], [__DIR__ . '/missing']] as $Paths) {
            try { EntityManagerFactory::Create($Connection, $Paths); self::fail('Invalid paths accepted'); }
            catch (\InvalidArgumentException) { self::assertSame([], $Connection->createSchemaManager()->listTableNames()); }
        }
        $Manager = EntityManagerFactory::Create($Connection, [__DIR__ . '/Fixtures']);
        (new SchemaTool($Manager))->createSchema($Manager->getMetadataFactory()->getAllMetadata());
        try {
            $Manager->wrapInTransaction(function ($Manager): void {
                $Manager->persist(new Author('rolled back')); $Manager->flush();
                throw new \RuntimeException('cancel');
            });
        } catch (\RuntimeException $Error) { self::assertSame('cancel', $Error->getMessage()); }
        self::assertSame(0, (int) $Connection->fetchOne('SELECT COUNT(*) FROM ender_test_authors'));
    }
}
