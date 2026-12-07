<?php

declare(strict_types=1);

namespace App\Command;

use App\Catalog\ProductClassExtender;
use Catlyn\Model\Asset;
use Catlyn\Model\DataObject;
use Catlyn\Model\DataObject\ClassDefinition;
use Catlyn\Model\Version;
use Catlyn\Tool;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Imports real products from Open Icecat (https://icecat.biz) into this installation.
 *
 * Starts from the seed products and follows their related products and accessories until the
 * limit is reached. Nothing from Icecat is stored in this repository: each installation fetches the
 * data itself, with its own Open Icecat account (free, register at https://icecat.biz), under the
 * Open Icecat licence: https://iceclog.com/open-content-license-opl/
 */
#[AsCommand(name: 'app:icecat:import', description: 'Import products with photos and specifications from Open Icecat')]
final class IcecatImportCommand extends Command
{
    private const API = 'https://live.icecat.biz/api';
    private const PRODUCT_CLASS = '\\Catlyn\\Model\\DataObject\\Product';
    private const CATEGORY_CLASS = '\\Catlyn\\Model\\DataObject\\Category';
    private const NOTICE = 'Product data and images: Open Icecat (icecat.biz), provided "as is" under the Open Icecat licence.';

    /** Current products from brands that publish their content in Open Icecat. */
    private const SEEDS = [
        'samsung:SM-S911BZKDEUB',  // Galaxy S23
        'samsung:SM-X710NZAAEUB',  // Galaxy Tab S9
        'lg:27UL850-W',            // 27" 4K monitor
        'epson:C11CJ67401',        // EcoTank ET-2810
        'tp-link:Archer AX55',     // Wi-Fi 6 router
        'kingston:SKC3000S/1024G', // NVMe SSD
        'jabra:20797-999-999',     // Evolve2 Buds
        'hp:RJ459AV',              // notebook with many related products
    ];

    /** Categories that are not products a shop shows on their own */
    private const SKIP_CATEGORIES = '/spare part|warranty|service|software licen|cable lock/i';

    public function __construct()
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('username', null, InputOption::VALUE_REQUIRED, 'Open Icecat user name (or set ICECAT_USERNAME)', getenv('ICECAT_USERNAME') ?: 'openIcecat-live')
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'Content language', 'en')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Start product: brand:code, a GTIN, or id:<icecat id>', self::SEEDS)
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Number of products to import', '500')
            ->addOption('per-category', null, InputOption::VALUE_REQUIRED, 'At most this many products per Icecat category', '30')
            ->addOption('images', null, InputOption::VALUE_REQUIRED, 'At most this many photos per product', '4');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $user = (string) $input->getOption('username');
        $lang = (string) $input->getOption('language');
        $limit = max(1, (int) $input->getOption('limit'));
        $perCategory = max(1, (int) $input->getOption('per-category'));
        $maxImages = max(1, (int) $input->getOption('images'));

        $product = ClassDefinition::getByName('Product');
        if (!$product || !ClassDefinition::getByName('Category')) {
            $io->error('The Product and Category classes are missing.');

            return Command::FAILURE;
        }
        if ($user === 'openIcecat-live') {
            $io->note('Using Icecat\'s public test account. For your own use, register a free Open Icecat account and pass --username or set ICECAT_USERNAME.');
        }

        Version::disable();
        DataObject::setHideUnpublished(false);
        (new ProductClassExtender())->extend($product, ['tags' => ['Icecat' => 'Icecat']]);

        $root = DataObject\Service::createFolderByPath('/Icecat/Products');
        $categoryRoot = $this->category(DataObject\Service::createFolderByPath('/Categories'), 'ICECAT', 'Icecat', 'Products imported from Open Icecat', null);

        $queue = array_map($this->seedQuery(...), (array) $input->getOption('seed'));
        $seen = [];
        $perCat = [];
        $imported = 0;
        $skipped = 0;
        $io->progressStart($limit);
        while ($queue && $imported < $limit) {
            $data = $this->fetch(array_shift($queue) + ['UserName' => $user, 'Language' => $lang]);
            if (!$data) {
                ++$skipped;
                continue;
            }
            $info = $data['GeneralInfo'];
            $id = (int) $info['IcecatId'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach ($data['ProductRelated'] ?? [] as $related) {
                if (!isset($seen[(int) $related['IcecatID']])) {
                    $queue[] = ['icecat_id' => (int) $related['IcecatID']];
                }
            }

            $categoryName = (string) ($info['Category']['Name']['Value'] ?? 'Other');
            $images = $this->imageUrls($data, $maxImages);
            if (!$images || preg_match(self::SKIP_CATEGORIES, $categoryName) || ($perCat[$categoryName] ?? 0) >= $perCategory) {
                continue;
            }
            $perCat[$categoryName] = ($perCat[$categoryName] ?? 0) + 1;

            $assets = [];
            foreach ($images as $n => $url) {
                if ($asset = $this->image($url, sprintf('/Icecat/Photos/%d', $id), sprintf('%d-%d.jpg', $id, $n + 1))) {
                    $assets[] = $asset;
                }
            }
            if (!$assets) {
                continue;
            }

            $category = $this->category($categoryRoot, 'ICECAT-' . ($info['Category']['CategoryID'] ?? '0'), $categoryName, null, $assets[0]);
            $this->product($root, $data, $category, $assets, $lang);
            ++$imported;
            $io->progressAdvance();
            usleep(150_000); // be gentle with the API
        }
        $io->progressFinish();

        $io->success(sprintf('Imported %d products in %d categories from Open Icecat%s.', $imported, count($perCat), $skipped ? sprintf(' (%d not available)', $skipped) : ''));
        $io->writeln(self::NOTICE);

        return Command::SUCCESS;
    }

    /** @return array<string, string|int> */
    private function seedQuery(string $seed): array
    {
        if (str_starts_with($seed, 'id:')) {
            return ['icecat_id' => (int) substr($seed, 3)];
        }
        if (ctype_digit($seed)) {
            return ['GTIN' => $seed];
        }
        [$brand, $code] = explode(':', $seed, 2) + [1 => ''];

        return ['Brand' => $brand, 'ProductCode' => $code];
    }

    /** The product's data, or null when Icecat has no open content for it. */
    private function fetch(array $query): ?array
    {
        $body = @file_get_contents(self::API . '?' . http_build_query($query), false, stream_context_create([
            'http' => ['timeout' => 30, 'ignore_errors' => true, 'header' => "Accept: application/json\r\nUser-Agent: Catlyn demo importer\r\n"],
        ]));
        $json = $body ? json_decode($body, true) : null;

        return isset($json['data']['GeneralInfo']['IcecatId']) ? $json['data'] : null;
    }

    /** @return list<string> */
    private function imageUrls(array $data, int $max): array
    {
        $urls = [];
        if (!empty($data['Image']['HighPic'])) {
            $urls[] = $data['Image']['HighPic'];
        }
        foreach ($data['Gallery'] ?? [] as $picture) {
            $url = $picture['Pic'] ?? $picture['Pic500x500'] ?? null;
            if ($url && ($picture['Type'] ?? 'ProductImage') === 'ProductImage') {
                $urls[] = $url;
            }
        }

        return \array_slice(array_values(array_unique($urls)), 0, $max);
    }

    private function image(string $url, string $folder, string $filename): ?Asset\Image
    {
        $asset = Asset::getByPath($folder . '/' . $filename);
        if ($asset instanceof Asset\Image) {
            return $asset;
        }
        $bytes = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 60, 'header' => "User-Agent: Catlyn demo importer\r\n"]]));
        if (!$bytes || @getimagesizefromstring($bytes) === false) {
            return null;
        }
        $asset = new Asset\Image();
        $asset->setParent(Asset\Service::createFolderByPath($folder));
        $asset->setFilename($filename);
        $asset->setData($bytes);
        $asset->save();

        return $asset;
    }

    private function category(DataObject\AbstractObject $parent, string $code, string $name, ?string $description, ?Asset\Image $image): DataObject\Concrete
    {
        $key = DataObject\Service::getValidKey($name, 'object');
        $class = self::CATEGORY_CLASS;
        $obj = DataObject::getByPath($parent->getRealFullPath() . '/' . $key);
        if ($obj instanceof DataObject\Concrete) {
            return $obj;
        }
        $obj = new $class();
        $obj->setParent($parent);
        $obj->setKey($key);
        $obj->set('code', $code);
        foreach (Tool::getValidLanguages() as $lang) {
            $obj->set('name', $name, $lang);
            $obj->set('description', $description, $lang);
        }
        $obj->set('image', $image);
        $obj->setPublished(true);
        $obj->save();

        return $obj;
    }

    /** @param list<Asset\Image> $images */
    private function product(DataObject\Folder $folder, array $data, DataObject\Concrete $category, array $images, string $lang): void
    {
        $info = $data['GeneralInfo'];
        $sku = 'IC-' . $info['IcecatId'];
        $class = self::PRODUCT_CLASS;
        $p = DataObject::getByPath($folder->getRealFullPath() . '/' . $sku) ?? new $class();
        \assert($p instanceof DataObject\Concrete);

        $summary = $info['SummaryDescription']['LongSummaryDescription'] ?? $info['SummaryDescription']['ShortSummaryDescription'] ?? '';
        $description = trim((string) ($info['Description']['LongDesc'] ?? ''));
        $html = ($description !== '' ? $description : '<p>' . htmlspecialchars($summary) . '</p>')
            . $this->specifications($data['FeaturesGroups'] ?? [])
            . '<p><small>' . htmlspecialchars(self::NOTICE) . '</small></p>';

        $p->setParent($folder);
        $p->setKey($sku);
        $p->set('sku', $sku);
        $p->set('ean', $info['GTIN'][0] ?? null);
        $p->set('mpn', $info['BrandPartCode'] ?? null);
        foreach (Tool::getValidLanguages() as $language) {
            $local = $language === $lang;
            $p->set('name', $info['Title'], $language);
            $p->set('shortDescription', $local ? ($info['SummaryDescription']['ShortSummaryDescription'] ?? null) : null, $language);
            $p->set('description', $local ? $html : null, $language);
        }
        $p->set('brand', $info['Brand']);
        $p->set('manufacturer', $info['Brand']);
        $p->set('productType', 'single');
        if ($date = \DateTime::createFromFormat('d-m-Y', (string) ($info['ReleaseDate'] ?? ''))) {
            $p->set('launchDate', \Carbon\Carbon::instance($date)->startOfDay());
        }
        $p->set('mainImage', $images[0]);
        $p->set('gallery', new DataObject\Data\ImageGallery(array_map(fn ($img) => new DataObject\Data\Hotspotimage($img), \array_slice($images, 1))));
        $p->set('categories', [$category]);
        $p->set('tags', ['Icecat']);
        $p->setPublished(true);
        $p->save();
    }

    /** The Icecat specifications as an HTML table per feature group. */
    private function specifications(array $groups): string
    {
        $html = '';
        foreach ($groups as $group) {
            $rows = '';
            foreach ($group['Features'] ?? [] as $feature) {
                $name = $feature['Feature']['Name']['Value'] ?? null;
                $value = $feature['PresentationValue'] ?? $feature['Value'] ?? null;
                if ($name !== null && $value !== null && $value !== '') {
                    $rows .= '<tr><th>' . htmlspecialchars((string) $name) . '</th><td>' . htmlspecialchars((string) $value) . '</td></tr>';
                }
            }
            if ($rows !== '') {
                $html .= '<h3>' . htmlspecialchars((string) ($group['FeatureGroup']['Name']['Value'] ?? '')) . '</h3><table>' . $rows . '</table>';
            }
        }

        return $html;
    }
}
