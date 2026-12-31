<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Response;
use RuntimeException;
use ZipArchive;

class AppleWalletService
{
    public function isConfigured(): bool
    {
        return filled(config('wallet.apple.pass_type_identifier'))
            && filled(config('wallet.apple.team_identifier'))
            && is_file((string) config('wallet.apple.certificate_path'))
            && is_file((string) config('wallet.apple.wwdr_certificate_path'));
    }

    public function serialNumber(User $user): string
    {
        return "rashi-card-{$user->cardCode()}";
    }

    public function cardCodeFromSerial(string $serial): string
    {
        return str_replace('rashi-card-', '', $serial);
    }

    public function authenticationToken(string $serial): string
    {
        return hash_hmac('sha256', $serial, (string) config('app.key'));
    }

    public function passData(User $user): array
    {
        $pass = [
            'formatVersion' => 1,
            'passTypeIdentifier' => config('wallet.apple.pass_type_identifier'),
            'teamIdentifier' => config('wallet.apple.team_identifier'),
            // Stable per user: adding the card again replaces the old one.
            'serialNumber' => $this->serialNumber($user),
            'organizationName' => config('wallet.organization_name'),
            // The card is the member's own: no Share button on it.
            'sharingProhibited' => true,
            'description' => config('wallet.organization_name'),
            'logoText' => config('wallet.organization_name'),
            'backgroundColor' => 'rgb(200, 85, 61)',
            'foregroundColor' => 'rgb(255, 255, 255)',
            'labelColor' => 'rgb(255, 228, 218)',
            // A servant scans this and enters the code on the redeem page.
            'barcodes' => [
                ['format' => 'PKBarcodeFormatQR', 'message' => $user->cardCode(), 'messageEncoding' => 'iso-8859-1'],
            ],
            'storeCard' => [
                // The طايو balance sits at the top, above the banner; the name is below it.
                'headerFields' => [
                    ['key' => 'points', 'label' => 'رصيدك', 'value' => '⭐ '.(int) $user->points.' طايو'],
                ],
                'secondaryFields' => [
                    ['key' => 'name', 'label' => 'الاسم', 'value' => $user->name, 'textAlignment' => 'PKTextAlignmentRight'],
                ],
            ],
        ];

        if (! Setting::cardQrVisible()) {
            unset($pass['barcodes']);
        }

        // With a web service iOS reports when the pass is added or removed. Apple only accepts https.
        $appUrl = rtrim((string) config('app.url'), '/');
        if (str_starts_with($appUrl, 'https://')) {
            $pass['webServiceURL'] = $appUrl.'/api/wallet/apple-service';
            $pass['authenticationToken'] = $this->authenticationToken($pass['serialNumber']);
        }

        return $pass;
    }

    public function download(User $user): Response
    {
        return response($this->pkpass($user), 200, [
            'Content-Type' => 'application/vnd.apple.pkpass',
            'Content-Disposition' => 'attachment; filename="rashi.pkpass"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Build the signed .pkpass archive and return its bytes.
     */
    public function pkpass(User $user): string
    {
        $files = ['pass.json' => json_encode($this->passData($user), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];

        foreach (glob(resource_path('wallet/*.png')) as $image) {
            $files[basename($image)] = file_get_contents($image);
        }

        $files['manifest.json'] = json_encode(array_map('sha1', $files), JSON_THROW_ON_ERROR);
        $files['signature'] = $this->sign($files['manifest.json']);

        $path = tempnam(sys_get_temp_dir(), 'pkpass');

        try {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::OVERWRITE);
            foreach ($files as $name => $content) {
                $zip->addFromString($name, $content);
            }
            $zip->close();

            return file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /**
     * Detached DER signature of the manifest, including Apple's WWDR certificate.
     */
    private function sign(string $manifest): string
    {
        $p12 = file_get_contents(config('wallet.apple.certificate_path'));

        if (! openssl_pkcs12_read($p12, $certs, (string) config('wallet.apple.certificate_password'))) {
            throw new RuntimeException('Cannot read the Apple Wallet certificate: '.openssl_error_string());
        }

        $in = tempnam(sys_get_temp_dir(), 'manifest');
        $out = tempnam(sys_get_temp_dir(), 'signature');

        try {
            file_put_contents($in, $manifest);

            $signed = openssl_cms_sign(
                $in,
                $out,
                $certs['cert'],
                $certs['pkey'],
                [],
                OPENSSL_CMS_BINARY | OPENSSL_CMS_DETACHED,
                OPENSSL_ENCODING_DER,
                config('wallet.apple.wwdr_certificate_path'),
            );

            if (! $signed) {
                throw new RuntimeException('Cannot sign the Apple Wallet pass: '.openssl_error_string());
            }

            return file_get_contents($out);
        } finally {
            @unlink($in);
            @unlink($out);
        }
    }
}
