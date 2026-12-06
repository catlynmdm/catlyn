# Maintenance Mode

Catlyn offers a maintenance mode, which restricts access to the admin user interface to the user that enabled the maintenance mode. It is session based 
and no other user will be able to access the website or the admin interface. 

All other users get a [default "Temporary not available" page](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/bundles/CoreBundle/public/misc/maintenance.html)
displayed. 

Moreover, maintenance scripts and headless executions of Catlyn will be prevented.
In addition, you can enable or disable the maintenance mode via the following console command:

```shell script
bin/console catlyn:maintenance-mode --enable
bin/console catlyn:maintenance-mode --disable
``` 

## Customize Maintenance Page

Overwrite the service `Catlyn\Bundle\CoreBundle\EventListener\MaintenancePageListener` in your `config/services.yaml`. 

```yaml
Catlyn\Bundle\CoreBundle\EventListener\MaintenancePageListener:
    calls:
        - [loadTemplateFromResource, ['@@App/Resources/misc/maintenance.html']]
```

Use loadTemplateFromPath if the file is located outside a bundle.

```yaml
Catlyn\Bundle\CoreBundle\EventListener\MaintenancePageListener:
    calls:
        - [loadTemplateFromPath, ['/templates/maintenance.html']]
```
