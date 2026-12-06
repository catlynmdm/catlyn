<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php84\Rector\FuncCall\AddEscapeArgumentRector;
use Rector\Php84\Rector\Param\ExplicitNullableParamTypeRector;
use Rector\Php85\Rector\ClassMethod\NullDebugInfoReturnRector;
use Rector\Php85\Rector\FuncCall\ArrayKeyExistsNullToEmptyStringRector;
use Rector\Php85\Rector\FuncCall\ChrArgModuloRector;
use Rector\Php85\Rector\FuncCall\OrdSingleByteRector;
use Rector\Php85\Rector\FuncCall\RemoveFinfoBufferContextArgRector;
use Rector\Php85\Rector\ShellExec\ShellExecFunctionCallOverBackticksRector;
use Rector\Php85\Rector\Switch_\ColonAfterSwitchCaseRector;
use Rector\ValueObject\PhpVersion;

// Deprecation fixes for PHP 8.4 and 8.5 only, no style changes.
// __sleep/__wakeup are left for manual review: stored serialized data depends on them.
return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/packages/catlyn/lib',
        __DIR__ . '/packages/catlyn/models',
        __DIR__ . '/packages/catlyn/bundles',
        __DIR__ . '/packages/admin-ui-classic-bundle/src',
        __DIR__ . '/packages/quill-bundle/src',
        __DIR__ . '/packages/catlyn/tests',
        __DIR__ . '/packages/admin-ui-classic-bundle/tests',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        __DIR__ . '/packages/catlyn/bundles/*/node_modules',
        __DIR__ . '/packages/catlyn/bundles/InstallBundle/dump',
        '*/tests/Support/_generated/*',
        '*/tests/_output/*',
    ])
    ->withCache(__DIR__ . '/var/cache/rector')
    ->withPhpVersion(PhpVersion::PHP_84)
    ->withRules([
        ExplicitNullableParamTypeRector::class,
        AddEscapeArgumentRector::class,
        ArrayKeyExistsNullToEmptyStringRector::class,
        ChrArgModuloRector::class,
        OrdSingleByteRector::class,
        RemoveFinfoBufferContextArgRector::class,
        NullDebugInfoReturnRector::class,
        ShellExecFunctionCallOverBackticksRector::class,
        ColonAfterSwitchCaseRector::class,
    ]);
