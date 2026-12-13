<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\DoctrineOrm;

use GalacticShrine\Translation\Contracts\ExceptionMessages;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Psr\Cache\CacheItemPoolInterface;

final class EntityManagerFactory
{
    /** Explicit attribute mapping; PHP 8.4 native lazy objects, no schema mutation.
     * Provide distinct PSR-6 pools/namespaces for different mapping configurations.
     * @param list<string> $EntityDirectories */
    public static function Create(
        Connection $Connection,
        array $EntityDirectories,
        ?CacheItemPoolInterface $MetadataCache = null,
        ?CacheItemPoolInterface $QueryCache = null,
    ): EntityManager {
        if ($EntityDirectories === []) {
            throw ExceptionMessages::Attach(
                new \InvalidArgumentException('At least one entity directory is required.'),
                'ender.doctrine.entity_configuration_required',
            );
        }
        $Paths = [];
        foreach ($EntityDirectories as $Directory) {
            if (!is_string($Directory) || !is_dir($Directory) || !is_readable($Directory)) {
                throw ExceptionMessages::Attach(
                    new \InvalidArgumentException('Entity directories must exist and be readable.'),
                    'ender.doctrine.entity_configuration_unavailable',
                );
            }
            $Paths[] = realpath($Directory);
        }
        $Configuration = new Configuration();
        $Configuration->setMetadataDriverImpl(new AttributeDriver(array_values(array_unique($Paths))));
        $Configuration->enableNativeLazyObjects(true);
        if ($MetadataCache !== null) { $Configuration->setMetadataCache($MetadataCache); }
        if ($QueryCache !== null) { $Configuration->setQueryCache($QueryCache); }
        return new EntityManager($Connection, $Configuration);
    }
}
