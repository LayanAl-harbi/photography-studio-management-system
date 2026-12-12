<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PhotographyPackage;
use Illuminate\Http\Request;

class SoapController extends Controller
{
    public function handle(Request $request)
    {
        $server = new \SoapServer(null, [
            'uri' => 'urn:atelier-frame',
            'soap_version' => SOAP_1_1,
        ]);

        $server->setObject(new PackageSoapService());

        ob_start();

        try {
            $server->handle($request->getContent());
            $xml = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        return response($xml, 200)
            ->header('Content-Type', 'text/xml; charset=UTF-8');
    }
}

class PackageSoapService
{
    public function getPackages()
    {
        return PhotographyPackage::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'duration'])
            ->toArray();
    }
}