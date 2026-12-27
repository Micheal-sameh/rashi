<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use GuzzleHttp\Client as HttpClient;

class GoogleDriveService
{
    protected ?Client $client = null;

    protected ?Drive $service = null;

    protected $folderId;

    public function __construct()
    {
        $this->folderId = config('services.google.folder_id') ?: '1MQUSdtkV519Mv-dr60xzZruoOcVwaEst';
    }

    /**
     * Build the Drive client on first use, so constructing the service
     * (e.g. via dependency injection) makes no network call.
     */
    protected function drive(): Drive
    {
        if ($this->service === null) {
            $this->client = new Client;
            // The library's default HTTP client never times out; a hung upload would
            // kill the job before it could email the reports.
            $this->client->setHttpClient(new HttpClient([
                'base_uri' => $this->client->getConfig('base_path'),
                'http_errors' => false,
                'connect_timeout' => 10,
                'timeout' => 120,
            ]));
            $this->client->setClientId(config('services.google.client_id'));
            $this->client->setClientSecret(config('services.google.client_secret'));
            $this->client->setRedirectUri(config('services.google.redirect_uri'));
            $this->client->setScopes([Drive::DRIVE_FILE]);

            // Set access token from refresh token
            $this->client->setAccessType('offline');
            $this->client->fetchAccessTokenWithRefreshToken(config('services.google.refresh_token'));

            $this->service = new Drive($this->client);
        }

        return $this->service;
    }

    /**
     * Upload a file to Google Drive
     *
     * @param  string  $fileContent  Binary content of the file
     * @param  string  $fileName  Name for the file
     * @param  string  $mimeType  MIME type of the file
     * @return array File ID and link
     */
    public function uploadFile($fileContent, $fileName, $mimeType = 'application/pdf')
    {
        $file = new DriveFile;
        $file->setName($fileName);
        $file->setParents([$this->folderId]);

        $createdFile = $this->drive()->files->create($file, [
            'data' => $fileContent,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id',
        ]);

        // No "anyone with the link" permission: the reports hold member data. The link only
        // opens for accounts that already have access to the Drive folder; recipients get
        // the files as email attachments.
        $fileId = $createdFile->id;
        $shareableLink = "https://drive.google.com/file/d/{$fileId}/view";

        return [
            'id' => $fileId,
            'link' => $shareableLink,
        ];
    }

    /**
     * Delete a file from Google Drive
     *
     * @param  string  $fileId
     * @return void
     */
    public function deleteFile($fileId)
    {
        try {
            $this->drive()->files->delete($fileId);
        } catch (\Exception $e) {
            \Log::error('Failed to delete file from Google Drive: '.$e->getMessage());
        }
    }
}
