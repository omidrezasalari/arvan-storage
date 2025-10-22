## arvan-storage

Facilitate working with Arvan Cloud Object Storage (S3-compatible) in Laravel.

### Features
- **Simple S3 client wrapper** for Arvan Cloud
- **Bucket management**: list, create, delete, ACL
- **Object operations**: upload, download, delete, ACL
- **Pre-signed URL** generation
- **Config publish** with sensible defaults and fallback to `.env`

### Requirements
- PHP >= 7.1.3
- Laravel 8+ (tested with Testbench)

### Installation
```bash
composer require omidrezasalari/arvan-storage
```

### Configuration
Publish the package config:
```bash
php artisan vendor:publish --tag=arvan_config
```
This creates `config/arvan_config.php`.

Environment variables used (with defaults):
- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_ENDPOINT` (e.g. `https://s3.ir-thr-at1.arvanstorage.com`)
- `AWS_DEFAULT_REGION` (default: `us-east-1`)
- `AWS_USE_PATH_STYLE_ENDPOINT` (default: `true`)

You can also override via `config/arvan_config.php` keys:
- `aws_access_key_id`, `aws_secret_access_key`, `endpoint`, `region`, `use_path_style_endpoint`

Note: Legacy keys `aws_key`, `aws_secret_key`, and `end_point` are supported for backward compatibility.

### Service Provider and Facade
The service provider is auto-discovered: `Omidrezasalari\ArvanStorage\StorageServiceProvider`.

To use the facade in code, import it:
```php
use Omidrezasalari\ArvanStorage\ArvanStorageFacade as ArvanStorage;
```
You may also resolve the service from the container:
```php
$storage = app(\Omidrezasalari\ArvanStorage\ArvanStorage::class);
```

### Usage Examples
List buckets:
```php
$buckets = ArvanStorage::listOwnBuckets();
```

Create a bucket:
```php
ArvanStorage::createBucket('my-bucket', 'public-read');
```

Upload a file (from Symfony UploadedFile or a file path):
```php
$key = ArvanStorage::putObject(null, $request->file('photo'), 'my-bucket');
// or with explicit name
$key = ArvanStorage::uploadObject('images/photo.jpg', storage_path('app/photo.jpg'), 'my-bucket');
```

Generate a pre-signed URL (default +1 hour):
```php
$url = ArvanStorage::createDownloadUrl('my-bucket', $key);
```

Download object contents (optionally save to a path):
```php
$contents = ArvanStorage::downloadObject('my-bucket', $key);
// Or save to disk
ArvanStorage::downloadObject('my-bucket', $key, storage_path('app/downloaded.jpg'));
```

Delete an object:
```php
ArvanStorage::deleteObject('my-bucket', $key);
```

### Testing
```bash
composer test
```

### License
MIT