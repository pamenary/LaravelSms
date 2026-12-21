# LaravelSms
package for send sms with laravel  (All gatways in Iran)

installation
------------
For install this package Edit your project's ```composer.json``` file to require pamenary/LaravelSms

```php
"require": {
  "pamenary/laravel-sms": "dev-master"
},
```

Now, update Composer:
```
composer update
```

Once composer is finished, you need to add the service provider. Open ```app/config/app.php```, and add a new item to the providers array.

```
Pamenary\LaravelSms\Laravel\SmsServiceProvider::class,
```

Next, add a Facade for more convenient usage. In ```app/config/app.php``` add the following line to the aliases array:

```
'Sms' => Pamenary\LaravelSms\Laravel\Facade\Sms::class,
```
Publish config files:
```
php artisan vendor:publish
```
for change username, password and other configuration change ```app/config/sms.php```

Usage
-----
### Send Message
```php
use Pamenary\LaravelSms\Sms;

$sms = new Sms();
$sms->sendSMS(['09123456789'], 'text message');
```

### Get Credit
```php
use Pamenary\LaravelSms\Sms;

$sms = new Sms();
$sms->getCredit();
```

### Gateway
https://azinweb.com/
http://arad-sms.ir
http://ariaideh.com
http://www.0098sms.com
http://500sms.ir
http://adpdigital.com/services
http://afe.ir
http://www.afilnet.com
http://sms.amansoft.ir
http://www.arkapayamak.ir
http://asanak.ir
http://asanak.ir
http://barzingostar.ir
http://www.bearsms.com
http://panelsms.bestit.co
http://bulutfon.com
http://caffeweb.com
http://chapargah.ir
http://chaparpanel.ir
http://csmsplus.mobilinkworld.com
http://sms.dot4all.it
http://esms24.ir
http://smspanel.faraed.com
http://www.farapayamak.com
http://farazpayam.com
https://farazsms.com (Faraz SMS - REST API with Api-Key, docs: https://docs.farazsms.com)
http://fayasms.ir
http://firstpayamak.ir
http://fortytwo.com
http://freepayamak.ir
http://sms.hostiran.net
http://melipayamak.ir
http://www.linepayamak.ir
http://saharsms.com
https://negar.armaghan.net
http://payamakaria.com

### Faraz SMS
Set ```'default' => 'farazsms'``` in ```config/sms.php``` and fill in your API key and sender line:

```php
'farazsms' => [
    'website'    => 'https://farazsms.com',
    'webService' => 'https://api.iranpayamak.com',
    'api_key'    => 'YOUR_API_KEY',
    'from'       => 'YOUR_LINE_NUMBER',
],
```

```php
use Pamenary\LaravelSms\Sms;
use Pamenary\LaravelSms\Gateways\FarazSmsGateway;

$sms = new Sms();
$sms->sendSMS(['09123456789'], 'text message');   // POST /ws/v1/sms/simple
$sms->getCredit();                                 // GET /ws/v1/account/balance

// Pattern (template) sending
$faraz = new FarazSmsGateway();
$faraz->sendPattern('09123456789', 'YOUR_PATTERN_CODE', ['code' => '12345']); // POST /ws/v1/sms/pattern
```

Requests are authenticated with the ```Api-Key``` header. See https://docs.farazsms.com for details.
