<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\DoctrineOrm\Tests\Fixtures;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ender_test_articles')]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    public ?int $Id = null;

    #[ORM\Version]
    #[ORM\Column(type: 'integer')]
    public int $Revision = 1;

    public function __construct(
        #[ORM\Column(length: 120)] public string $Title,
        #[ORM\ManyToOne(targetEntity: Author::class, cascade: ['persist'])]
        #[ORM\JoinColumn(nullable: false)]
        public Author $Author,
    ) {}
}
