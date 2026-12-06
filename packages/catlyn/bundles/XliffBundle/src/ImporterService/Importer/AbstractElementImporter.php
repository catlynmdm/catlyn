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

namespace Catlyn\Bundle\XliffBundle\ImporterService\Importer;

use Exception;
use Catlyn;
use Catlyn\Bundle\XliffBundle\AttributeSet\Attribute;
use Catlyn\Bundle\XliffBundle\AttributeSet\AttributeSet;
use Catlyn\Bundle\XliffBundle\Event\Model\TranslationXliffEvent;
use Catlyn\Bundle\XliffBundle\Event\XliffEvents;
use Catlyn\Model\Element;

class AbstractElementImporter implements ImporterInterface
{
    public function import(AttributeSet $attributeSet, bool $saveElement = true): void
    {
        $translationItem = $attributeSet->getTranslationItem();
        $element = $translationItem->getElement();

        $event = new TranslationXliffEvent($attributeSet);
        Catlyn::getEventDispatcher()->dispatch($event, XliffEvents::XLIFF_ATTRIBUTE_SET_IMPORT);

        $attributeSet = $event->getAttributeSet();

        if (!$element instanceof Element\ElementInterface || $attributeSet->isEmpty()) {
            return;
        }

        $targetLanguage = $attributeSet->getTargetLanguages()[0];
        foreach ($attributeSet->getAttributes() as $attribute) {
            $this->importAttribute($element, $targetLanguage, $attribute);
        }

        if ($saveElement) {
            $this->saveElement($element);
        }
    }

    /**
     * @throws Exception
     */
    protected function importAttribute(Element\ElementInterface $element, string $targetLanguage, Attribute $attribute): void
    {
        if ($attribute->getType() === Attribute::TYPE_PROPERTY) {
            $property = $element->getProperty($attribute->getName(), true);
            if ($property) {
                $property->setData($attribute->getContent());
            } else {
                $element->setProperty($attribute->getName(), 'text', $attribute->getContent(), false, true);
            }
        }
    }

    /**
     * @throws Exception
     */
    protected function saveElement(Element\ElementInterface $element): void
    {
        try {
            $element->save();
        } catch (Exception $e) {
            throw new Exception('Unable to save ' . Element\Service::getElementType($element) . ' with id ' . $element->getId() . ' because of the following reason: ' . $e->getMessage());
        }
    }
}
