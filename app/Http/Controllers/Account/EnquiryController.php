<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    /**
     * List the messages the customer sent from the website's forms.
     */
    public function index(Request $request): View
    {
        return view('account.enquiries', [
            'enquiries' => $request->user('customer')->enquiries()->latest()->paginate(10),
        ]);
    }
}
