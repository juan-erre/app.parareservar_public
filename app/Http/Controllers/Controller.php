<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;         // Con esto todos nuestros controllers incluyen use AuthorizesRequests; y podrán utilizar: $this->authorize(...)
}

