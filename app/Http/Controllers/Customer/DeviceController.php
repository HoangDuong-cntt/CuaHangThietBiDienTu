<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $devices = Device::query()
            ->with(['variant.product.images'])
            ->where('user_id', $request->user()->getKey())
            ->latest('id')
            ->paginate(12);

        return view('store.devices.index', ['devices' => $devices]);
    }
}
