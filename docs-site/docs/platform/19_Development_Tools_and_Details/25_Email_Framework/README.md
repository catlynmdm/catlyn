# Email Framework

## General Information
The Catlyn Email Framework provides an easy way to send/create emails with Catlyn.
  
For this you have several components:
* Document\\Email
* [Catlyn\Mail](./01_Catlyn_Mail.md)

Catlyn provides a `Catlyn\Mail` Class which extends the `\Symfony\Component\Mime\Email` Class. 
If email settings are configured in your `config/config.yaml` then on initializing 
`Catlyn\Mail` object, these settings applied automatically

It is recommended to configure email settings in `config/config.yaml` file:
```yaml
catlyn:
    email:
        sender:
            name: 'Catlyn Demo'
            email: demo@pimcore.com
        return:
            name: ''
            email: ''
```
and debug email addresses should be configured in Admin *Settings* > *System* > *Debug* > *Debug Email Addresses*.

If the Debug Mode is enabled, all emails will be sent to the
Debug Email recipients defined in *Settings* > *System* > *Debug* > *Debug Email Addresses*.
Additionally the debug information (to whom the email would have been sent) is appended to the email
and the Subject contains the prefix "Debug email:".

This is done by extending Symfony Mailer, with injected service `RedirectingPlugin`, which calls beforeSendPerformed before mail is sent and sendPerformed immediately after email is sent.

Emails are sent via transport and `\Catlyn\Mailer` requires transports: `main` for sending emails and  `catlyn_newsletter` for sending newsletters(if newsletter specific settings are used and CatlynNewsletterBundle is enabled and installed), which needs to be configured in your config.yaml e.g.,
```yaml
framework:
    mailer:
        transports:
            main: smtp://user:pass@smtp.example.com:port
            catlyn_newsletter: smtp://user:pass@smtp.example.com:port
```
Please refer to the [Transport Setup](https://symfony.com/doc/current/mailer.html#transport-setup) for further details on how this can be set up.


Catlyn provides a `Document Email` type where you can define the recipients ... (more information 
[here](../../03_Documents/README.md)) and Twig variables. 

To send a email you just create a `Email Document` in the Catlyn Backend UI, define the subject, 
recipients, add Dynamic Placeholders... and pass this document to the `Catlyn\Mail` object. All 
nasty stuff (creating valid URLs, embedding CSS, compile Less files, rendering the document..) is 
automatically handled by the `Catlyn\Mail` object.

In the `Settings` section of the `Email Document` you can use `Full Username <user@domain.fr>` or `Full Username (user@domain.fr)` to set full username.

## Usage Example
Lets assume that we have created a `Email Document` in the Catlyn Backen UI (`/email/myemaildocument`) 
which looks like this:

![Catlyn Mail](/platform/img/catlyn-mail.png)

To send this document as email we just have to write the following code-snippet in our controller 
action:

```php
//dynamic parameters
$params = array('firstName' => 'Pim',
                'lastName' => 'Core',
                'product' => \Catlyn\Model\DataObject::getById(73613)
                );
 
//sending the email
$mail = new \Catlyn\Mail();
$mail->to('example@pimcore.org');
$mail->setDocument('/email/myemaildocument');
$mail->setParams($params);
$mail->send();
```

you can access the parameters in your mail content.
```twig
Hello {{ firstName }} {{ lastName }}
Regarding the product {{ product.getName() }} ....
```

#### Sending a Plain Text Email:
```php
$mail = new \Catlyn\Mail();
$mail->to('example@pimcore.org');
$mail->text("This is just plain text");
$mail->send();
```

#### Sending a Rich Text (HTML) Email: 
```php
$mail = new \Catlyn\Mail();
$mail->to('example@pimcore.org');
$mail->bcc("bcc@pimcore.org");
$mail->html("<b>some</b> rich text");
$mail->send();
```

## Sandbox Restrictions
Sending mails renders user controlled twig templates in a sandbox with restrictive 
security policies for tags, filters & functions. Please use following configuration to allow more in template rendering:

```yaml
    catlyn:
          templating_engine:
              twig:
                sandbox_security_policy:
                  tags: ['if']
                  filters: ['upper']
                  functions: ['include', 'path']
```
