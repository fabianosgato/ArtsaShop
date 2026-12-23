<?php

namespace Modules\System\Http\Controllers\Wsdadm;

use App\Models\SeoRedirect;
use Idea\Framework\Admin\AdminController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SeoRedirectController extends AdminController
{

    public bool $buttonInsert = true;

    public function index()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'system::grids.seo-redirect-grid']);
    }

    public function notFound()
    {
        return view('wsdadm.partials.grids', ['componentName' => 'system::grids.seo-404-log-grid']);
    }

    public function insert(Request $request)
    {
        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.seo-redirect-form',
            'data' => [
                'from_path' => $request->get('from', ''),
                'status_code' => 301,
                'is_active' => true,
            ]
        ]);
    }

    public function edit($id)
    {
        $redirect = SeoRedirect::query()->find((int) $id);

        if (!$redirect) {
            Session::flash('error', "Redirect inexistente com o ID {$id}!");
            return redirect()->route('wsdadm.seo-redirects');
        }

        return view('wsdadm.partials.forms', [
            'componentName' => 'system::form.seo-redirect-form',
            'data' => $redirect->toArray()
        ]);
    }

}
