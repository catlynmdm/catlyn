# Static Helpers

Catlyn offers some static helpers:

## Catlyn Tool
The `Catlyn\Tool` class is a collection of general service methods. Their names should be self-explaining, just have a look at the [class source file](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Tool.php).

Particular useful can be following methods:
* `isValidPath()`
* `getValidLanguages()`
* `getHostname()`
* `getHostUrl()`
* `classExists()`
* `getMail()`

### E-Mail
There is a convenience function which allows any Catlyn system component or plugin to use a 
preconfigured `Symfony\Component\Mime\Email` instance based on the Catlyn system settings' email configuration.

```php
$mail = Catlyn\Tool::getMail($recipients, $subject);
// For any plugin or website applications it might be convenient to use this mail configuration instead of having to care for these settings themselves.
```


## Element Service
The `Catlyn\Model\Element\Service` class is a collection of service methods for elements (documents, assets, objects). 
Their names should be self-explaining, just have a look at the [class source file](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/models/Element/Service.php). 

Particular useful can be following methods:
* `getElementByPath()`
* `getSafeCopyName()`
* `pathExists()`
* `getElementById()`
* `getElementType()`
* `createFolderByPath()`
* `getValidKey()`


Also have a look at the sub classes `Catlyn\Model\Asset\Service`, `Catlyn\Model\Document\Service` and 
`Catlyn\Model\DataObject\Service`. 


### Document-Service
A useful service method for documents is `Catlyn\Model\Document\Service::render()`. 

You can use this helper to render a page outside of a view, for example to send mails. 

##### Example:
```php
$optionalParams = ['foo' => 'bar', 'hum'=>'bug'];
$useLayout = true;
$content = Document\Service::render(Document::getById(2), $optionalParams, $useLayout);
echo $content;
```
