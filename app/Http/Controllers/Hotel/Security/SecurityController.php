<?php

namespace App\Http\Controllers\Hotel\Security;

use App\Http\Controllers\Controller;
use App\Models\Hotel;

abstract class SecurityController extends Controller
{
    protected function hotel(): Hotel
    {
        return auth()->user()->hotel()->firstOrFail();
    }
}