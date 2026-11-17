# Ender Doctrine ORM

Package optionnel **ender/doctrine-orm** : ender/doctrine-dbal, Doctrine ORM ^3.8 et PSR Cache. Version verrouillée : ORM 3.8.0.

```php
$EntityManager = \GalacticShrine\Ender\DoctrineOrm\EntityManagerFactory::Create(
    $Connection,
    [$Project . '/src/Entity'],
    MetadataCache: $MetadataCache,
    QueryCache: $QueryCache,
);
```

Mapping par attributs Doctrine, objets paresseux natifs PHP 8.4, aucune création automatique de table. persist/flush, repositories, relations, transactions et verrouillage optimiste restent les API natives Doctrine.

Les deux caches PSR-6 sont facultatifs et valent null par défaut. En exploitation, fournir des pools avec des espaces de noms distincts par application/configuration de mapping. L'application contrôle le cycle de vie de l'EntityManager : clear entre les travaux d'un worker, nouvelle instance après fermeture sur erreur.

Les schémas applicatifs évoluent via les migrations. SchemaTool n'est utilisé directement que dans les bases jetables des tests. Les types GsId tiers ne sont pas enregistrés automatiquement.

[Conteneur Ender et migration](../Php-Ender-Documentation/DOCTRINE.md).
