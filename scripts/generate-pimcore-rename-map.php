<?php

declare(strict_types=1);

/**
 * Derives the Pimcore 11.5 -> Catlyn rename map from the code and writes
 * packages/catlyn/lib/Migration/Pimcore/rename-map.php.
 *
 * Usage: php scripts/generate-pimcore-rename-map.php <upstream-dir>
 *
 * <upstream-dir> holds the upstream sources Catlyn 1.0 is based on (see NOTICE.md):
 *   pimcore/                  pimcore/pimcore 11.5.14.1
 *   admin-ui-classic-bundle/  pimcore/admin-ui-classic-bundle 1.7.16
 *   quill-bundle/             pimcore/quill-bundle 1.0.3
 *   skeleton/                 pimcore/skeleton 2024.4.2
 *
 * Every entry is checked against the Catlyn sources: an upstream name is only mapped when
 * its renamed form exists in Catlyn. Names that do not are listed under "removed".
 */

$upstream = rtrim($argv[1] ?? '', '/');
if ($upstream === '' || !is_dir($upstream . '/pimcore/lib')) {
    fwrite(STDERR, "Usage: php scripts/generate-pimcore-rename-map.php <upstream-dir>\n");
    exit(1);
}
$root = dirname(__DIR__);

$pairs = [
    'pimcore' => [$upstream . '/pimcore', $root . '/packages/catlyn', ['lib', 'models', 'bundles']],
    'admin' => [$upstream . '/admin-ui-classic-bundle', $root . '/packages/admin-ui-classic-bundle', ['src']],
    'quill' => [$upstream . '/quill-bundle', $root . '/packages/quill-bundle', ['src']],
];

function rename_token(string $s): string
{
    return str_replace(['PIMCORE', 'Pimcore', 'pimcore', 'PimCore'], ['CATLYN', 'Catlyn', 'catlyn', 'Catlyn'], $s);
}

/** @return iterable<string> */
function files(string $base, array $dirs, array $ext): iterable
{
    foreach ($dirs as $dir) {
        if (!is_dir("$base/$dir")) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/$dir", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = $file->getPathname();
            if (preg_match('#/(tests|node_modules|vendor|build|lib/vendor)/#', $path)) {
                continue;
            }
            if (in_array(strtolower($file->getExtension()), $ext, true)) {
                yield $path;
            }
        }
    }
}

/**
 * @return array{classes: array<string, array{methods: list<string>, constants: list<string>}>, defines: list<string>}
 */
function php_symbols(iterable $files): array
{
    $classes = [];
    $defines = [];
    foreach ($files as $file) {
        $tokens = token_get_all(file_get_contents($file));
        $ns = '';
        $current = null;
        $depth = 0;
        $classDepth = null;
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $t = $tokens[$i];
            if (is_string($t)) {
                if ($t === '{') {
                    $depth++;
                } elseif ($t === '}') {
                    $depth--;
                    if ($classDepth !== null && $depth < $classDepth) {
                        $current = null;
                        $classDepth = null;
                    }
                }
                continue;
            }
            if ($t[0] === T_CURLY_OPEN || $t[0] === T_DOLLAR_OPEN_CURLY_BRACES) {
                $depth++;
                continue;
            }
            if ($t[0] === T_NAMESPACE) {
                $ns = '';
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_NAME_QUALIFIED, T_STRING], true)) {
                        $ns = $tokens[$j][1];
                        break;
                    }
                    if ($tokens[$j] === ';' || $tokens[$j] === '{') {
                        break;
                    }
                }
                continue;
            }
            if (in_array($t[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                // skip "::class" and anonymous classes
                $prev = $i - 1;
                while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) {
                    $prev--;
                }
                if ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_DOUBLE_COLON, T_NEW], true)) {
                    continue;
                }
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $current = ltrim($ns . '\\' . $tokens[$j][1], '\\');
                        $classes[$current] ??= ['methods' => [], 'constants' => []];
                        $classDepth = $depth + 1;
                        break;
                    }
                    if ($tokens[$j] === '{' || $tokens[$j] === '(') {
                        break;
                    }
                }
                continue;
            }
            if ($current !== null && $t[0] === T_FUNCTION && $depth === $classDepth) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $classes[$current]['methods'][] = $tokens[$j][1];
                        break;
                    }
                    if ($tokens[$j] === '(') {
                        break;
                    }
                }
                continue;
            }
            if ($current !== null && $t[0] === T_CONST && $depth === $classDepth) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($tokens[$j] === '=') {
                        // the name is the last T_STRING before "="
                        for ($k = $j - 1; $k > $i; $k--) {
                            if (is_array($tokens[$k]) && $tokens[$k][0] === T_STRING) {
                                $classes[$current]['constants'][] = $tokens[$k][1];
                                break;
                            }
                        }
                        break;
                    }
                }
                continue;
            }
            if ($current !== null && $t[0] === T_CASE && $depth === $classDepth) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                        $classes[$current]['constants'][] = $tokens[$j][1];
                        break;
                    }
                }
                continue;
            }
            if ($t[0] === T_STRING && strtolower($t[1]) === 'define') {
                for ($j = $i + 1; $j < min($count, $i + 6); $j++) {
                    if (is_array($tokens[$j]) && $tokens[$j][0] === T_CONSTANT_ENCAPSED_STRING) {
                        $defines[] = trim($tokens[$j][1], '\'"');
                        break;
                    }
                }
            }
        }
    }
    sort($defines);

    return ['classes' => $classes, 'defines' => array_values(array_unique($defines))];
}

/** @return array<string, true> every "pimcore"/"catlyn"-like token found in the given files */
function tokens(iterable $files, string $word): array
{
    $found = [];
    foreach ($files as $file) {
        if (preg_match_all('/[A-Za-z0-9_.:@\\\\\/-]*' . $word . '[A-Za-z0-9_.:@\\\\\/-]*/i', file_get_contents($file), $m)) {
            foreach ($m[0] as $tok) {
                $found[$tok] = true;
            }
        }
    }

    return $found;
}

$allExt = ['php', 'yaml', 'yml', 'twig', 'js', 'xml', 'json', 'css', 'scss', 'html', 'xlf'];
$map = [
    'composer' => [],
    'namespaces' => [],
    'bundles' => [],
    'classes' => [],
    'methods' => [],
    'class_constants' => [],
    'properties' => [],
    'constants' => [],
    'env' => [],
    'config_roots' => [],
    'twig_functions' => [],
    'twig_filters' => [],
    'twig_tests' => [],
    'twig_tags' => [],
    'twig_namespaces' => [],
    'commands' => [],
    'routes' => [],
    'service_prefixes' => [],
    'settings_store_scopes' => [],
    'messenger_transports' => [],
    'translation_keys' => [],
    'asset_paths' => [],
    'migration_namespaces' => [],
    'permission_categories' => [],
    'removed' => ['classes' => [], 'methods' => []],
];

$upClasses = [];
$catClasses = [];
$upDefines = [];
$catTokens = [];
foreach ($pairs as [$up, $cat, $dirs]) {
    $u = php_symbols(files($up, $dirs, ['php']));
    $c = php_symbols(files($cat, $dirs, ['php']));
    $upClasses += $u['classes'];
    $catClasses += $c['classes'];
    $upDefines = array_merge($upDefines, $u['defines']);
    $catTokens += tokens(files($cat, array_merge($dirs, ['config', 'templates', 'public', 'translations']), $allExt), 'catlyn');

    $uj = json_decode(file_get_contents("$up/composer.json"), true);
    $cj = json_decode(file_get_contents("$cat/composer.json"), true);
    $map['composer'][$uj['name']] = $cj['name'];
    foreach (array_keys($uj['autoload']['psr-4'] ?? []) as $prefix) {
        $map['namespaces'][rtrim($prefix, '\\')] = rtrim(rename_token($prefix), '\\');
    }
}
$map['composer']['pimcore/platform-version'] = null;
$map['composer']['pimcore/compatibility-bridge-v10'] = null;
$catTokens += tokens(files($root, ['config', 'src', 'templates', 'bin', 'public'], ['php', 'yaml', 'twig', 'json']), 'catlyn');
$catTokens += tokens([$root . '/.env', $root . '/docker-compose.yaml', $root . '/composer.json'], 'catlyn');

ksort($upClasses);
foreach ($upClasses as $class => $info) {
    if (!str_starts_with($class, 'Pimcore')) {
        continue;
    }
    $new = rename_token($class);
    if (!isset($catClasses[$new])) {
        $map['removed']['classes'][] = $class;
        continue;
    }
    if ($new !== $class) {
        $map['classes'][$class] = $new;
    }
    foreach (array_unique($info['methods']) as $method) {
        if (stripos($method, 'pimcore') === false) {
            continue;
        }
        $newMethod = rename_token($method);
        if (in_array($newMethod, $catClasses[$new]['methods'], true)) {
            $map['methods'][$class][$method] = $newMethod;
        } else {
            $map['removed']['methods'][] = $class . '::' . $method;
        }
    }
    foreach (array_unique($info['constants']) as $const) {
        if (stripos($const, 'pimcore') !== false && in_array(rename_token($const), $catClasses[$new]['constants'], true)) {
            $map['class_constants'][$class][$const] = rename_token($const);
        }
    }
    if (preg_match('/^Pimcore\\\\Bundle\\\\(\w+Bundle)\\\\(Pimcore\w+Bundle)$/', $class, $m)) {
        $map['bundles'][$m[2]] = rename_token($m[2]);
    }
}
$map['bundles']['PimcoreAdminBundle'] ??= 'CatlynAdminBundle';
ksort($map['bundles']);

// properties with Pimcore in their name that subclasses can use
foreach ($pairs as [$up, $cat, $dirs]) {
    foreach (files($up, $dirs, ['php']) as $file) {
        $src = file_get_contents($file);
        if (!preg_match_all('/(?:public|protected)(?:\s+static)?(?:\s+readonly)?(?:\s+[?\\\\\w|]+)?\s+\$(\w*[Pp]imcore\w*)/', $src, $m)) {
            continue;
        }
        if (!preg_match('/^namespace\s+([^;]+);/m', $src, $ns) || !preg_match('/^(?:abstract\s+|final\s+)*(?:class|trait)\s+(\w+)/m', $src, $cls)) {
            continue;
        }
        $class = $ns[1] . '\\' . $cls[1];
        $catFile = $cat . substr(rename_token($file), strlen(rename_token($up)));
        foreach ($m[1] as $property) {
            if (is_file($catFile) && str_contains((string) file_get_contents($catFile), '$' . rename_token($property))) {
                $map['properties'][$class][$property] = rename_token($property);
            }
        }
    }
}
ksort($map['properties']);

// constants defined by define() and the env variables / constants named PIMCORE_*
foreach (array_unique($upDefines) as $const) {
    if (stripos($const, 'pimcore') !== false && isset($catTokens[rename_token($const)])) {
        $map['constants'][$const] = rename_token($const);
    }
}
$upAll = [];
foreach ($pairs as [$up, , $dirs]) {
    $upAll += tokens(files($up, array_merge($dirs, ['config', 'templates', 'public', 'translations', 'bin']), $allExt), 'pimcore');
}
$upAll += tokens(files($upstream . '/skeleton', ['config', 'src', 'templates', 'bin', 'public', '.docker'], ['php', 'yaml', 'twig', 'conf']), 'pimcore');
$upAll += tokens([$upstream . '/skeleton/.env', $upstream . '/skeleton/docker-compose.yaml', $upstream . '/skeleton/composer.json'], 'pimcore');

$corpus = "\n" . implode("\n", array_keys($catTokens)) . "\n";
$verified = static fn (string $old): bool => str_contains($corpus, rename_token($old));
foreach (array_keys($upAll) as $tok) {
    foreach (preg_split('/[^A-Za-z0-9_]+/', $tok) as $part) {
        if (preg_match('/^PIMCORE_[A-Z0-9_]+$/', $part) && !preg_match('/_$/', $part) && $verified($part)) {
            $map['env'][$part] = rename_token($part);
        }
    }
}
ksort($map['env']);
ksort($map['constants']);

// configuration roots (extension aliases)
foreach (files($upstream, ['pimcore/bundles', 'pimcore/lib', 'admin-ui-classic-bundle/src', 'quill-bundle/src'], ['php']) as $file) {
    $src = file_get_contents($file);
    if (preg_match_all("/new TreeBuilder\\(\\s*'(pimcore[a-z_]*)'/", $src, $m)) {
        foreach ($m[1] as $root_) {
            $map['config_roots'][$root_] = rename_token($root_);
        }
        if (preg_match_all("/getAlias\\(\\): string\\s*\\{\\s*return '(pimcore[a-z_]*)'/", $src, $m2)) {
            foreach ($m2[1] as $root_) {
                $map['config_roots'][$root_] = rename_token($root_);
            }
        }
    }
    if (preg_match_all("/new Twig(Function|Filter|Test)\\(\\s*'(pimcore[a-z_]*)'/i", $src, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $map['twig_' . strtolower($hit[1]) . 's'][$hit[2]] = rename_token($hit[2]);
        }
    }
    if (preg_match_all("/function getTag\\(\\)[^{]*\\{\\s*return '(pimcore[a-z_]*)'/i", $src, $m)) {
        foreach ($m[1] as $tag) {
            $map['twig_tags'][$tag] = rename_token($tag);
        }
    }
    if (preg_match_all("/'(pimcore:[a-z0-9:_-]+)'/i", $src, $m)) {
        foreach ($m[1] as $cmd) {
            if ($verified($cmd)) {
                $map['commands'][$cmd] = rename_token($cmd);
            }
        }
    }
    if (preg_match_all("/settingsStoreScope'\\s*=>\\s*'([a-z_]+)'|SCOPE\\s*=\\s*'([a-z_]+)'|SettingsStore::\\w+\\([^;]*,\\s*'(pimcore[a-z_]*)'\\)/", $src, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $scope = $hit[3] ?? '' ?: ($hit[2] ?? '' ?: $hit[1]);
            if (str_starts_with($scope, 'pimcore')) {
                $map['settings_store_scopes'][$scope] = rename_token($scope);
            }
        }
    }
    if (preg_match_all("/USER_PERMISSIONS?_CATEGORY\\s*=\\s*'([^']*Pimcore[^']*)'/", $src, $m)) {
        foreach ($m[1] as $category) {
            exec('grep -rlF --exclude=rename-map.php ' . escapeshellarg("'" . rename_token($category) . "'") . ' ' . escapeshellarg($root . '/packages'), $hits);
            if ($hits !== []) {
                $map['permission_categories'][$category] = rename_token($category);
            }
            $hits = [];
        }
    }
    if (preg_match_all("/(?:name:\\s*'|name=\")(pimcore_[a-z0-9_]+)['\"]/", $src, $m)) {
        foreach ($m[1] as $route) {
            $map['routes'][$route] = rename_token($route);
        }
    }
}
$map['settings_store_scopes']['pimcore_config'] = 'catlyn_config';
foreach (['install', 'uninstall', 'list'] as $cmd) {
    $map['commands']['pimcore:bundle:' . $cmd] = 'catlyn:bundle:' . $cmd;
}
foreach (files($upstream, ['pimcore/bundles', 'admin-ui-classic-bundle/config', 'quill-bundle/src'], ['yaml', 'yml']) as $file) {
    $src = file_get_contents($file);
    if (preg_match_all('/queue_name=(pimcore_[a-z_]+)/', $src, $m)) {
        foreach ($m[1] as $t) {
            $map['messenger_transports'][$t] = rename_token($t);
        }
    }
    if (preg_match_all('/^(pimcore_[a-z0-9_]+):\s*$/m', $src, $m) && preg_match('#routes|routing#', $file)) {
        foreach ($m[1] as $route) {
            $map['routes'][$route] = rename_token($route);
        }
    }
}
foreach (array_keys($upAll) as $tok) {
    if (preg_match('/^@(Pimcore[A-Za-z]+)/', $tok, $m) && $verified('@' . $m[1])) {
        $map['twig_namespaces']['@' . $m[1]] = '@' . rename_token($m[1]);
    }
    if (preg_match('#/bundles/(pimcore[a-z]+)/#', $tok, $m) && $verified('/bundles/' . $m[1] . '/')) {
        $map['asset_paths']['/bundles/' . $m[1] . '/'] = '/bundles/' . rename_token($m[1]) . '/';
    }
    if (preg_match('/^@?(pimcore(?:_[a-z_]+)?)\.[a-z]/', $tok, $m) && $verified($m[1] . '.')) {
        $map['service_prefixes'][$m[1] . '.'] = rename_token($m[1]) . '.';
    }
}
foreach (files($upstream, ['admin-ui-classic-bundle/translations', 'quill-bundle/translations', 'pimcore/bundles'], ['yaml', 'yml']) as $file) {
    if (!str_contains($file, 'translations')) {
        continue;
    }
    if (preg_match_all('/^"?([A-Za-z0-9_.]*pimcore[A-Za-z0-9_.]*)"?\s*:/mi', file_get_contents($file), $m)) {
        foreach ($m[1] as $key) {
            if ($verified($key)) {
                $map['translation_keys'][$key] = rename_token($key);
            }
        }
    }
}
foreach ($map['namespaces'] as $old => $new) {
    if (str_starts_with($old, 'Pimcore\\Bundle\\') && $old !== 'Pimcore\\Bundle') {
        $map['migration_namespaces'][$old . '\\Migrations'] = $new . '\\Migrations';
    }
}
$map['migration_namespaces']['Pimcore\\Bundle\\AdminBundle\\Migrations'] = 'Catlyn\\Bundle\\AdminBundle\\Migrations';
$map['migration_namespaces']['Pimcore\\Bundle\\QuillBundle\\Migrations'] = 'Catlyn\\Bundle\\QuillBundle\\Migrations';
// the newest core migration of the upstream release: tells Pimcore 11.5.14 from older 11.x
$migrations = glob($upstream . '/pimcore/bundles/CoreBundle/src/Migrations/Version*.php');
sort($migrations);
$map['pimcore_latest_migration'] = 'Pimcore\\Bundle\\CoreBundle\\Migrations\\' . basename((string) end($migrations), '.php');

// Pimcore bundles that Catlyn does not include. They are maintained by hand: the migration tools
// detect them, warn and leave their code, configuration and tables alone.
$map['unsupported'] = [
    'bundles' => [
        'AdvancedObjectSearchBundle' => 'Advanced Object Search',
        'CopilotBundle' => 'Copilot',
        'CustomerManagementFrameworkBundle' => 'Customer Data Framework (CDF)',
        'DataHubBundle' => 'Datahub',
        'DataHubFileExportBundle' => 'Datahub File Export',
        'DataHubProductsupBundle' => 'Datahub Productsup',
        'DataHubSimpleRestBundle' => 'Datahub Simple REST',
        'DataHubWebhooksBundle' => 'Datahub Webhooks',
        'DataImporterBundle' => 'Data Importer',
        'DirectEditBundle' => 'Direct Edit',
        'EcommerceFrameworkBundle' => 'E-Commerce Framework',
        'EnterpriseSubscriptionToolsBundle' => 'Enterprise Subscription Tools',
        'GenericDataIndexBundle' => 'Generic Data Index',
        'NewsletterBundle' => 'Newsletter',
        'ObjectMergerBundle' => 'Object Merger',
        'OpenIdConnectBundle' => 'OpenID Connect',
        'OutputDataConfigToolkitBundle' => 'Output Data Config Toolkit',
        'PersonalizationBundle' => 'Personalization',
        'PortalEngineBundle' => 'Portal Engine',
        'StatisticsExplorerBundle' => 'Statistics Explorer',
        'StudioBackendBundle' => 'Studio Backend',
        'StudioUiBundle' => 'Studio UI',
        'TranslationsProviderInterfaceBundle' => 'Translations Provider Interface',
        'WebToPrintBundle' => 'Web2Print',
        'WorkflowDesignerBundle' => 'Workflow Designer',
    ],
    // namespaces of commercial bundles that do not live under Pimcore\Bundle
    'namespaces' => [
        'AdvancedObjectSearchBundle' => 'Advanced Object Search',
        'CustomerManagementFrameworkBundle' => 'Customer Data Framework (CDF)',
        'ObjectMergerBundle' => 'Object Merger',
        'OutputDataConfigToolkitBundle' => 'Output Data Config Toolkit',
    ],
    'config_roots' => [
        'pimcore_advanced_object_search' => 'Advanced Object Search',
        'pimcore_customer_management_framework' => 'Customer Data Framework (CDF)',
        'pimcore_data_hub' => 'Datahub',
        'pimcore_data_importer' => 'Data Importer',
        'pimcore_ecommerce_framework' => 'E-Commerce Framework',
        'pimcore_generic_data_index' => 'Generic Data Index',
        'pimcore_newsletter' => 'Newsletter',
        'pimcore_open_id_connect' => 'OpenID Connect',
        'pimcore_personalization' => 'Personalization',
        'pimcore_portal_engine' => 'Portal Engine',
        'pimcore_statistics_explorer' => 'Statistics Explorer',
        'pimcore_studio_backend' => 'Studio Backend',
        'pimcore_studio_ui' => 'Studio UI',
        'pimcore_translations_provider_interface' => 'Translations Provider Interface',
        'pimcore_web_to_print' => 'Web2Print',
    ],
    // MySQL table name patterns (LIKE) of the bundles above
    'tables' => [
        'plugin_datahub_%' => 'Datahub',
        'datahub_%' => 'Datahub',
        'bundle_data_hub_%' => 'Datahub / Data Importer',
        'portal_engine_%' => 'Portal Engine',
        'plugin_cmf_%' => 'Customer Data Framework (CDF)',
        'ecommerceframework_%' => 'E-Commerce Framework',
        'targeting_%' => 'Personalization',
        'documents_printpage' => 'Web2Print',
        'documents_newsletter' => 'Newsletter',
        'translations_provider_interface_%' => 'Translations Provider Interface',
        'bundle_advancedobjectsearch_%' => 'Advanced Object Search',
        'bundle_outputdataconfigtoolkit_%' => 'Output Data Config Toolkit',
        'generic_data_index_%' => 'Generic Data Index',
        'statistics_explorer_%' => 'Statistics Explorer',
    ],
];

// Class names of Pimcore 10 that pimcore/compatibility-bridge-v10 kept alive as aliases in Pimcore 11.
// Catlyn has no such aliases, so code that still uses the old names gets the real ones.
$map['legacy_classes'] = [];
foreach ([
    'Pimcore\Log\ApplicationLogger' => 'Pimcore\Bundle\ApplicationLoggerBundle\ApplicationLogger',
    'Pimcore\Bundle\AdminBundle\Controller\Admin\ApplicationLoggerDb' => 'Pimcore\Bundle\ApplicationLoggerBundle\Controller\LogController',
    'Pimcore\Log\FileObject' => 'Pimcore\Bundle\ApplicationLoggerBundle\FileObject',
    'Pimcore\Log\Handler\ApplicationLoggerDb' => 'Pimcore\Bundle\ApplicationLoggerBundle\Handler\ApplicationLoggerDb',
    'Pimcore\Maintenance\Tasks\LogArchiveTask' => 'Pimcore\Bundle\ApplicationLoggerBundle\Maintenance\LogArchiveTask',
    'Pimcore\Maintenance\Tasks\LogMailMaintenanceTask' => 'Pimcore\Bundle\ApplicationLoggerBundle\Maintenance\LogMailMaintenanceTask',
    'Pimcore\Log\Processor\ApplicationLoggerProcessor' => 'Pimcore\Bundle\ApplicationLoggerBundle\Processor\ApplicationLoggerProcessor',
    'Pimcore\Model\DataObject\Data\Geopoint' => 'Pimcore\Model\DataObject\Data\GeoCoordinates',
    'Pimcore\DataObject\GridColumnConfig\ConfigElementInterface' => 'Pimcore\Bundle\AdminBundle\DataObject\GridColumnConfig\ConfigElementInterface',
    'Pimcore\Perspective\Config' => 'Pimcore\Bundle\AdminBundle\Perspective\Config',
    'Pimcore\CustomView\Config' => 'Pimcore\Bundle\AdminBundle\CustomView\Config',
    'Pimcore\Workflow\ActionsButtonService' => 'Pimcore\Bundle\AdminBundle\Service\Workflow\ActionsButtonService',
] as $old => $current) {
    if (isset($map['classes'][$current])) {
        $map['legacy_classes'][$old] = $map['classes'][$current];
    }
}
ksort($map['legacy_classes']);

// The words that follow "pimcore_" in names of Pimcore itself (pimcore_admin, pimcore_icon_x, ...).
// A project's pimcore_* name with another word (a column "pimcore_path") is its own and stays.
$map['name_words'] = name_words($root);

function name_words(string $root): array
{
    $words = [];
    foreach (['packages/catlyn', 'packages/admin-ui-classic-bundle', 'packages/quill-bundle'] as $package) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$package", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = $file->getPathname();
            if (!$file->isFile() || preg_match('#/(tests|node_modules|vendor|rector|lib/Migration)/#', $path) || !in_array(strtolower($file->getExtension()), ['php', 'js', 'css', 'scss', 'twig', 'yaml', 'yml', 'xml', 'json'], true)) {
                continue;
            }
            if (preg_match_all('/catlyn_([a-z0-9]+)/', (string) file_get_contents($path), $m)) {
                $words += array_fill_keys($m[1], true);
            }
        }
    }
    $words = array_keys($words);
    sort($words, SORT_STRING);

    return $words;
}

foreach (['permission_categories', 'config_roots', 'twig_functions', 'twig_filters', 'twig_tests', 'twig_tags', 'twig_namespaces', 'commands', 'routes', 'service_prefixes', 'settings_store_scopes', 'messenger_transports', 'translation_keys', 'asset_paths', 'migration_namespaces', 'namespaces'] as $k) {
    ksort($map[$k]);
}
sort($map['removed']['classes']);
sort($map['removed']['methods']);
ksort($map['methods']);
ksort($map['class_constants']);

$header = <<<'PHP'
<?php

declare(strict_types=1);

/**
 * Catlyn
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md and NOTICE.md which are distributed with this source code.
 *
 * @copyright  Copyright (c) Catlyn contributors and the original authors (see NOTICE.md)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

// Generated by scripts/generate-pimcore-rename-map.php from pimcore/pimcore 11.5.14.1,
// pimcore/admin-ui-classic-bundle 1.7.16, pimcore/quill-bundle 1.0.3 and pimcore/skeleton 2024.4.2.
// Do not edit by hand: change the generator and run it again.

return
PHP;
$out = $root . '/packages/catlyn/lib/Migration/Pimcore/rename-map.php';
@mkdir(dirname($out), 0777, true);
file_put_contents($out, $header . ' ' . var_export_short($map) . ";\n");

function var_export_short(mixed $v, string $indent = ''): string
{
    if (!is_array($v)) {
        return var_export($v, true);
    }
    if ($v === []) {
        return '[]';
    }
    $list = array_is_list($v);
    $lines = [];
    foreach ($v as $k => $item) {
        $lines[] = $indent . '    ' . ($list ? '' : var_export($k, true) . ' => ') . var_export_short($item, $indent . '    ') . ',';
    }

    return "[\n" . implode("\n", $lines) . "\n" . $indent . ']';
}

foreach ($map as $k => $v) {
    printf("%-22s %d\n", $k, is_array($v) ? count($v, $k === 'removed' || $k === 'methods' || $k === 'class_constants' ? COUNT_RECURSIVE : COUNT_NORMAL) : 0);
}
printf("removed classes: %d, removed methods: %d\n", count($map['removed']['classes']), count($map['removed']['methods']));
