# Adding Object Layout Types

> Note: This feature is available since v6.6.1 

With plugins, it is also possible to add individual layout types for Catlyn Objects. 
Following steps are necessary to do so: 

1) Create a PHP class for server-side implementation:
   This class needs to extend `Catlyn\Model\DataObject\ClassDefinition\Layout` and defines which settings your data type has and how it is read for the Catlyn Admin Ui.
   
   For examples have a look at the Catlyn core layout types at 
   [github](https://github.com/catlynmdm/catlyn/tree/main/packages/catlyn/models/DataObject/ClassDefinition/Layout). 

2) Create JavaScript class for Class Definition editor: 
   This JavaScript class defines the config options in class editor. 

   It needs to extend `catlyn.object.classes.layout.layout`, be located in namespace `catlyn.object.classes.layout` and named after the 
   `$fieldtype` property of the corresponding PHP class.
     
   For examples have a look at the Catlyn core layout types at  
   [github](https://github.com/catlynmdm/catlyn/tree/main/packages/admin-ui-classic-bundle/public/js/catlyn/object/classes/layout)

3) Create JavaScript class for object editor:
   This JavaScript class defines the representation of the layout type in the *object editor*. You can use very simple ExtJS elements here.

   It needs to extend `catlyn.object.abstract`, be located in namespace `catlyn.object.layout` and named after the 
   `$fieldtype` property of the corresponding PHP class.
     
   For examples have a look at the Catlyn core layout types at  
   [github](https://github.com/catlynmdm/catlyn/tree/main/packages/admin-ui-classic-bundle/public/js/catlyn/object/layout)
    
4) Register a layout type in Catlyn by extending the `catlyn.objects.class_definitions.data.layout` configuration. 
   This can be done in any config file which is loaded (e.g. `config/config.yaml`), but if you provide the layout type 
   with a bundle you should define it in a configuration file which is [automatically loaded](./03_Auto_Loading_Config_And_Routing_Definitions.md). 

   Example:
    ```yaml
    # config/config.yaml
    
    catlyn:
        objects:
            class_definitions:
                layout:
                    map:
                      myLayoutType: \App\Model\DataObject\ClassDefinition\Layout\MyLayoutType
    ```

5) Add your layout type in the context menu of the Class Definition editor.
   You can do this via the JavaScript UI events.

   Here is an example:
    ```javascript
   document.addEventListener(catlyn.events.prepareClassLayoutContextMenu, (e) => {
        if (e.detail.allowedTypes.root !== undefined) {
            e.detail.allowedTypes.root.push('myLayoutType');
        }
   });
   ```
   
   You can also add the layout type to any currently supported layout types by using this code snippet:
   ```javascript
   for (let layout in allowedTypes) {
       if (allowedTypes[layout] !== undefined
           && allowedTypes[layout].length > 0
       ) {
           allowedTypes[layout].push('myLayoutType')
       }
   }
   ```
