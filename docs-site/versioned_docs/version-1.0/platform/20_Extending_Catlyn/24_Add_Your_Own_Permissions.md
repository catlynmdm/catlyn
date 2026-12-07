# Add Your Own Permissions

## Add your permission to the database
Choose a custom unique name and add it to the `users_permission_definitions` table in your database.
You should now be able to select the permission in the users/roles tabs:
![CustomPermissionCatlyn](/platform/img/custom_permissions_catlyn.png)

## Verify the permission

### Inside an AdminController
```php
namespace App\Controller;

use Catlyn\Controller\UserAwareController;
use Catlyn\Controller\Traits\JsonHelperTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminController extends UserAwareController
{
    use JsonHelperTrait;
    /**
     * @Route("/admin/my-admin-action")
     */
    public function myAdminAction(Request $request): Response
    {
        $catlynUser = $this->getCatlynUser();

        if ($catlynUser?->isAllowed('my_permission')) {
            // ...
        }
        
        return $this->jsonResponse(['success' => true]);
    }
}
```

### In the frontend (bundle)
```js
document.addEventListener(catlyn.events.catlynReady, (e) => {
    if(catlyn.currentuser.permissions.indexOf("my_permission") >= 0) {
        //...
    }
});
```
