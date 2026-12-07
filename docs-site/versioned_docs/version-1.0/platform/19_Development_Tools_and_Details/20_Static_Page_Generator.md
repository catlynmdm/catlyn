# Static Page Generator
Catlyn offers a Static Page Generator service, which is used to generate HTML pages from Catlyn documents. This generator service works by taking a Catlyn document with content and templates and renders them into a full HTML page, that can served directly from the server without the intervention of templating engine.

## Enable Static Page generator for a Document
To enable automatic static page generation on document save or by CLI command, go to Document -> Settings -> Satic Page Generator.
![Static Page Settings](/platform/img/static_page1.png)

Mark enable checkbox and define optional lifetime for static pages (which regenerates static page after lifetime) and save document.

Once, the static page generator is enabled, the document icon changes to grey icon:
![Static Page Detail](/platform/img/static_page2.png)

and last generated information is displayed in document settings, when the generation is requested from frontend or cli command.
![Static Page Detail](/platform/img/static_page3.png)

In addition, if you are using default local storage for static pages, then make sure your project `.htaccess` has this below section (after the `# Thumbnails` section), which is responsible for looking up static page before passing to templating engine. 
```apache
# static pages
SetEnvIf Request_URI ^(.*)$ STATIC_PAGE_URI=$1
SetEnvIf Request_URI / STATIC_PAGE_URI=/%home

RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)
RewriteCond %{QUERY_STRING}   !(catlyn_editmode=true|catlyn_preview|catlyn_version)
RewriteCond %{DOCUMENT_ROOT}/var/tmp/pages%{STATIC_PAGE_URI}.html -f
RewriteRule ^(.*)$ /var/tmp/pages%{STATIC_PAGE_URI}.html [PT,L]
```

If you are using NGINX as web server, this must be added **before** the `server` block
```nginx
map $args $static_page_root {
    default                                 /var/tmp/pages;
    "~*(^|&)catlyn_editmode=true(&|$)"     /var/nonexistent;
    "~*(^|&)catlyn_preview=true(&|$)"      /var/nonexistent;
    "~*(^|&)catlyn_version=[^&]+(&|$)"     /var/nonexistent;
}

map $uri $static_page_uri {
    default                                 $uri;
    "/"                                     /%home;
}
```
and the following modification must be done to the location block that matches all requests 
```nginx
server {
    ... 
    
    location / {
        error_page 404 /meta/404;
        try_files $static_page_root$static_page_uri.html $uri /index.php$is_args$args;
    }
    
    ...
}
```

## Processing
Once the static generator option is enabled, Catlyn generates static pages on following actions:
 - First request to the page, after updating and saving the document in admin.
 - Maintenance job
 - CLI command
 
In background, maintenance job takes care of generating static pages for documents on regular intervals. However, you can also use CLI command to generate static pages on demand:
  `php bin/console catlyn:documents:generate-static-pages`
 
 also, you can filter the documents by parent path, which should processed for static generation:
 `php bin/console catlyn:documents:generate-static-pages -p /en/Magazine`

### Absolute URLs and HTTPS
If you are generating absolute URLs via CLI command, please keep in mind that due to the nature of CLI not being executed in the HTTP context,
you may need to set the `default_uri` or the request context parameters.
```yaml
    framework:
        router:
            default_uri: 'https://example.org/my/path/'
```
source: https://symfony.com/doc/6.4/routing.html#generating-urls-in-commands

```yaml
# config/services.yaml
parameters:
    router.request_context.scheme: 'https'
    asset.request_context.secure: true
```
source: https://symfony.com/doc/6.4/routing.html#forcing-https-on-generated-urls

### SSI
If you want to add NGINX SSI module for generating the static pages, you can add following config:
```yaml
catlyn:
    document:
        static_page_generator:
            headers:
                - { name: "Surrogate-Capability", value: 'device="SSI/1.0"' }
```
Now the maintenance command can generate SSI includes in the static files like a normal page load.


## Storage
By default, Catlyn stores the generated HTML pages on local path: `'document_root/public/var/tmp/pages'`.

It is possible to customize the local storage path for static pages by defining Flysystem config in config.yaml:
```yaml
flysystem:
    storages:
        catlyn.document_static.storage:
            # Storage for generated static document pages, e.g. .html files generated out of Catlyn documents
            # which are then delivered directly by the web-server
            adapter: 'local'
            visibility: public
            options:
                directory: '%kernel.project_dir%/public/var/tmp/pages'
```

## Static Page Generate Router
In case, you are using custom remote storage for static pages and need to serve pages from this remote location, then you would need to enable the static page router with following configuration in config.yaml:

```yaml
catlyn:
    documents:
        static_page_router:
            enabled: true
            route_pattern: '@^/(en/Magazine|de/Magazin)@'
```

| config         | Description                                                   |
|----------------|---------------------------------------------------------------|
| enabled        | Set it true to enable Static Page Router                      |
| route_pattern  | Regular expression to match routes for static page rendering  |


## Use Static Page HTML files with mainDomain instead path
Enable the main domain option to get the static pages with starting main domain instead of the keys from Catlyn documents.

```yaml
catlyn:
    documents:
        static_page_generator:
            use_main_domain: true
```
| config         | Description                                                   |
|----------------|---------------------------------------------------------------|
| use_main_domain| Use tmp path like /public/var/tmp/pages/my-domain.com/en.html |

NGINX Config Changes:
```nginx
map $args $static_page_root {
    default                                 /var/tmp/pages/$host;
    "~*(^|&)catlyn_editmode=true(&|$)"     /var/nonexistent;
    "~*(^|&)catlyn_preview=true(&|$)"      /var/nonexistent;
    "~*(^|&)catlyn_version=[^&]+(&|$)"     /var/nonexistent;
}

map $uri $static_page_uri {
    default                                 $uri;
    "/"                                     /%home;
}
```



## Static Page Generation With Ajax Request
The static pages with XMLHttpRequest fetches the data and displays it on the page, just like a standard document page. 
However, if you are using the Fetch API to request the data, then must add the `XMLHttpRequest` header as shown below, 
otherwise the sub-request will replace the content of the generated static page.

```js
fetch('/test/page', {
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
    }
})
```
