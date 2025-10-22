<?php

namespace Omidrezasalari\ArvanStorage;

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

class ArvanStorage
{
    /** @var S3Client */
    private $client;

    public function __construct(?S3Client $client = null)
    {
        if ($client instanceof S3Client) {
            $this->setClient($client);
            return;
        }

        // Lazily create client with configuration fallbacks
        $this->clientIsExist();
    }

    /**
     * Resolve configuration values with sensible fallbacks.
     */
    private function getResolvedConfig(): array
    {
        $endpoint = config('arvan_config.endpoint')
            ?? config('arvan_config.end_point')
            ?? env('AWS_ENDPOINT');

        $key = config('arvan_config.aws_access_key_id')
            ?? config('arvan_config.aws_key')
            ?? env('AWS_ACCESS_KEY_ID');

        $secret = config('arvan_config.aws_secret_access_key')
            ?? config('arvan_config.aws_secret_key')
            ?? env('AWS_SECRET_ACCESS_KEY');

        $region = config('arvan_config.region', env('AWS_DEFAULT_REGION', 'us-east-1'));
        $usePathStyle = (bool) config('arvan_config.use_path_style_endpoint', env('AWS_USE_PATH_STYLE_ENDPOINT', true));

        return [
            'endpoint' => $endpoint,
            'key' => $key,
            'secret' => $secret,
            'region' => $region,
            'use_path_style' => $usePathStyle,
        ];
    }

    /**
     * Set Client
     * @param S3Client $client
     *
     * @return void
     */
    private function setClient(S3Client $client): void
    {
        $this->client = $client;
    }

    /**
     * Get Client
     *
     * @return S3Client
     */
    private function getClient(): S3Client
    {
        return $this->client;
    }

    /**
     * make Aws connection
     */
    private function connection(): void
    {
        $cfg = $this->getResolvedConfig();

        $this->setClient(new S3Client([
            'region' => $cfg['region'],
            'version' => '2006-03-01',
            'endpoint' => $cfg['endpoint'],
            'credentials' => [
                'key' => $cfg['key'],
                'secret' => $cfg['secret'],
            ],
            'use_path_style_endpoint' => $cfg['use_path_style'],
        ]));
    }


    /**
     * Check client is exist.
     */
    private function clientIsExist(): void
    {
        if (! $this->client) {
            $this->connection();
        }
    }

    /**
     * View your own buckets.
     */
    public function listOwnBuckets(): array
    {
        $listResponse = $this->getClient()->listBuckets();
        return $listResponse['Buckets'] ?? [];
    }

    /**
     * create new bucket.
     *
     * @param string $bucketName
     */
    public function createBucket(string $bucketName, string $acl = 'public-read'): array
    {
        $result = $this->getClient()->createBucket([
            'ACL' => $acl,
            'Bucket' => $bucketName,
        ]);

        return method_exists($result, 'toArray') ? $result->toArray() : (array) $result;
    }

    /**
     * Bucket content lists
     *
     * @param $bucketName
     */
    public function bucketContentList(string $bucketName): array
    {
        $objectsListResponse = $this->getClient()->listObjects([
            'Bucket' => $bucketName,
        ]);
        return $objectsListResponse['Contents'] ?? [];
    }

    /**
     * delete bucket
     *
     * @param $bucketName
     */
    public function deleteBucket(string $bucketName)
    {
        return $this->getClient()->deleteBucket(['Bucket' => $bucketName]);
    }

    /**
     * Get bucket acl
     *
     * @param $bucketName
     *
     * @return \Aws\Result
     */
    public function getBucketAcl(string $bucketName)
    {
        return $this->getClient()->getBucketAcl([
            'Bucket' => $bucketName,
        ]);
    }

    /**
     * put bucket acl
     *
     * @param string $bucketName
     * @param string $acl
     */
    public function putBucketAcl(string $bucketName, string $acl = 'public-read'): void
    {
        $this->getClient()->putBucketAcl([
            'ACL' => $acl,
            'Bucket' => $bucketName,
        ]);
    }

    /**
     * create new object
     *
     * @param $bucketName
     * @param $fileName
     * @param $content
     */
    public function createObject(string $bucketName, string $fileName, $content, string $acl = 'public-read'): void
    {
        $this->getClient()->putObject([
            'Bucket' => $bucketName,
            'Key' => $fileName,
            'Body' => $content,
            'ACL' => $acl,
        ]);
    }

    /**
     * Upload a file using an auto-generated key prefix.
     * Accepts either an absolute file path or an instance of Symfony UploadedFile.
     */
    public function putObject(?string $prefix, $file, string $bucketName, string $acl = 'public-read')
    {
        try {
            $prefix = $prefix ?? (string) time();
            $originalName = method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : basename((string) $file);
            $key = $prefix . '-' . $originalName;

            $source = method_exists($file, 'getRealPath') ? $file->getRealPath() : (string) $file;

            $this->getClient()->putObject([
                'Bucket' => $bucketName,
                'Key' => $key,
                'SourceFile' => $source,
                'ACL' => $acl,
            ]);

            return $key;
        } catch (S3Exception $e) {
            return $e->getMessage() . "\n";
        }
    }

    /**
     * Upload a file with an explicit key.
     * Accepts either an absolute file path or an instance of Symfony UploadedFile.
     */
    public function uploadObject(string $fileName, $file, string $bucketName, string $acl = 'public-read')
    {
        try {
            $source = method_exists($file, 'getRealPath') ? $file->getRealPath() : (string) $file;

            $this->getClient()->putObject([
                'Bucket' => $bucketName,
                'Key' => $fileName,
                'SourceFile' => $source,
                'ACL' => $acl,
            ]);

            return $fileName;
        } catch (S3Exception $e) {
            return $e->getMessage() . "\n";
        }
    }

    public function getObjectUrl(string $bucket, string $fileName, $ttl = null): string
    {
        // For SDK v3: getObjectUrl optionally accepts expiration
        return $this->getClient()->getObjectUrl($bucket, $fileName, $ttl);
    }

    /**
     * change object acl.
     *
     * @param $bucketName
     * @param $fileName
     * @param $acl
     */
    public function changeObjectAcl(string $bucketName, string $fileName, string $acl): void
    {
        $this->getClient()->putObjectAcl([
            'Bucket' => $bucketName,
            'Key' => $fileName,
            'ACL' => $acl
        ]);
    }

    /**
     * delete a object
     *
     * @param $bucketName
     * @param $fileName
     */
    public function deleteObject(string $bucketName, string $fileName): void
    {
        $this->getClient()
            ->deleteObject(['Bucket' => $bucketName, 'Key' => $fileName]);
    }

    /**
     * download a object
     *
     * @param $bucketName
     * @param $fileName
     */
    public function downloadObject(string $bucketName, string $fileName, ?string $destinationPath = null)
    {
        $object = $this->getClient()->getObject([
            'Bucket' => $bucketName,
            'Key' => $fileName,
        ]);

        $contents = (string) $object['Body'];

        if ($destinationPath !== null) {
            file_put_contents($destinationPath, $contents);
        }

        return $contents;
    }

    /**
     * create download url
     *
     * @param $bucketName
     * @param $fileName
     */
    public function createDownloadUrl(string $bucketName, string $fileName, string $expiresIn = '+1 hour'): string
    {
        $command = $this->getClient()->getCommand('GetObject', [
            'Bucket' => $bucketName,
            'Key' => $fileName,
        ]);

        $request = $this->getClient()->createPresignedRequest($command, $expiresIn);

        return (string) $request->getUri();
    }
}
