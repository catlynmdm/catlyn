<?php

/**
 * Fields Summary:
 * - capacity [numeric]
 * - chemistry [select]
 * - removable [checkbox]
 */

return \Catlyn\Model\DataObject\Objectbrick\Definition::__set_state(array(
   'dao' => NULL,
   'key' => 'Battery',
   'parentClass' => NULL,
   'implementsInterfaces' => NULL,
   'title' => 'Battery',
   'group' => NULL,
   'layoutDefinitions' => 
  \Catlyn\Model\DataObject\ClassDefinition\Layout\Panel::__set_state(array(
     'name' => 'catlyn_root',
     'type' => NULL,
     'region' => NULL,
     'title' => NULL,
     'width' => 0,
     'height' => 0,
     'collapsible' => false,
     'collapsed' => false,
     'bodyStyle' => NULL,
     'datatype' => 'layout',
     'children' => 
    array (
      0 => 
      \Catlyn\Model\DataObject\ClassDefinition\Layout\Panel::__set_state(array(
         'name' => 'battery',
         'type' => NULL,
         'region' => NULL,
         'title' => 'Battery',
         'width' => 0,
         'height' => 0,
         'collapsible' => false,
         'collapsed' => false,
         'bodyStyle' => NULL,
         'datatype' => 'layout',
         'children' => 
        array (
          0 => 
          \Catlyn\Model\DataObject\ClassDefinition\Data\Numeric::__set_state(array(
             'name' => 'capacity',
             'title' => 'Capacity (mAh)',
             'tooltip' => NULL,
             'mandatory' => false,
             'noteditable' => false,
             'index' => false,
             'locked' => false,
             'style' => NULL,
             'permissions' => NULL,
             'fieldtype' => '',
             'relationType' => false,
             'invisible' => false,
             'visibleGridView' => true,
             'visibleSearch' => true,
             'blockedVarsForExport' => 
            array (
            ),
             'defaultValue' => NULL,
             'integer' => false,
             'unsigned' => false,
             'minValue' => NULL,
             'maxValue' => NULL,
             'unique' => false,
             'decimalSize' => NULL,
             'decimalPrecision' => 0,
             'width' => NULL,
             'defaultValueGenerator' => '',
          )),
          1 => 
          \Catlyn\Model\DataObject\ClassDefinition\Data\Select::__set_state(array(
             'name' => 'chemistry',
             'title' => 'Chemistry',
             'tooltip' => NULL,
             'mandatory' => false,
             'noteditable' => false,
             'index' => false,
             'locked' => false,
             'style' => NULL,
             'permissions' => NULL,
             'fieldtype' => '',
             'relationType' => false,
             'invisible' => false,
             'visibleGridView' => true,
             'visibleSearch' => true,
             'blockedVarsForExport' => 
            array (
            ),
             'options' => 
            array (
              0 => 
              array (
                'key' => 'Li-ion',
                'value' => 'liion',
              ),
              1 => 
              array (
                'key' => 'Li-polymer',
                'value' => 'lipo',
              ),
              2 => 
              array (
                'key' => 'NiMH',
                'value' => 'nimh',
              ),
            ),
             'defaultValue' => NULL,
             'columnLength' => 190,
             'dynamicOptions' => false,
             'defaultValueGenerator' => '',
             'width' => NULL,
             'optionsProviderType' => NULL,
             'optionsProviderClass' => NULL,
             'optionsProviderData' => NULL,
          )),
          2 => 
          \Catlyn\Model\DataObject\ClassDefinition\Data\Checkbox::__set_state(array(
             'name' => 'removable',
             'title' => 'Removable',
             'tooltip' => NULL,
             'mandatory' => false,
             'noteditable' => false,
             'index' => false,
             'locked' => false,
             'style' => NULL,
             'permissions' => NULL,
             'fieldtype' => '',
             'relationType' => false,
             'invisible' => false,
             'visibleGridView' => true,
             'visibleSearch' => true,
             'blockedVarsForExport' => 
            array (
            ),
             'defaultValue' => NULL,
             'defaultValueGenerator' => '',
          )),
        ),
         'locked' => false,
         'blockedVarsForExport' => 
        array (
        ),
         'fieldtype' => 'panel',
         'layout' => NULL,
         'border' => false,
         'icon' => NULL,
         'labelWidth' => 100,
         'labelAlign' => 'left',
      )),
    ),
     'locked' => false,
     'blockedVarsForExport' => 
    array (
    ),
     'fieldtype' => 'panel',
     'layout' => NULL,
     'border' => false,
     'icon' => NULL,
     'labelWidth' => 100,
     'labelAlign' => 'left',
  )),
   'fieldDefinitionsCache' => NULL,
   'blockedVarsForExport' => 
  array (
  ),
   'activeDispatchingEvents' => 
  array (
  ),
   'classDefinitions' => 
  array (
    0 => 
    array (
      'classname' => 'Device',
      'fieldname' => 'specs',
    ),
  ),
   'activeDispatchingEvents' => 
  array (
  ),
));
