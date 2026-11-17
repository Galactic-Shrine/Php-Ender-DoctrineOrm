<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\DoctrineOrm\Tests\Fixtures;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ender_test_authors')]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    public ?int $Id = null;

    public function __construct(#[ORM\Column(length: 120)] public string $Name) {}
}
